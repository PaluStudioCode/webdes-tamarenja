<?php

namespace App\Http\Controllers\Panel;

use App\Enums\JenisDokumenApbdes;
use App\Enums\KelompokPosApbdes;
use App\Http\Controllers\Controller;
use App\Models\Apbdes;
use App\Models\ApbdesRincian;
use App\Models\ProfilDesa;
use App\Services\ApbdesService;
use App\Services\PdfService;
use App\Services\TahunAnggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApbdesController extends Controller
{
    public function __construct(
        protected ApbdesService $apbdesService,
        protected TahunAnggaranService $tahunAnggaranService,
    ) {}

    /**
     * Halaman pengelolaan APBDes Multi-Tahun (/panel/apbdes).
     * Tidak lagi membuat dokumen APBDes Rp 0 otomatis saat hanya membuka/ganti tahun sesi.
     */
    public function index(Request $request): Response
    {
        $profilDesa = ProfilDesa::singleton();
        $defaultTahun = (int) ($profilDesa?->tahun_anggaran_aktif ?? now()->year);
        $tahunAnggaran = (int) ($request->input('tahun')
            ?? ($request->hasSession() ? $request->session()->get('filter_tahun', $defaultTahun) : $defaultTahun));

        if ($request->filled('tahun') && $request->hasSession()) {
            $request->session()->put('filter_tahun', $tahunAnggaran);
        }

        $murni = Apbdes::query()
            ->with('rincian')
            ->where('tahun_anggaran', $tahunAnggaran)
            ->where('jenis_dokumen', JenisDokumenApbdes::Murni)
            ->first();

        $perubahan = Apbdes::query()
            ->with('rincian')
            ->where('tahun_anggaran', $tahunAnggaran)
            ->where('jenis_dokumen', JenisDokumenApbdes::Perubahan)
            ->first();

        $requestedJenis = $request->input('jenis_dokumen');
        if ($requestedJenis === JenisDokumenApbdes::Murni->value && $murni !== null) {
            $selectedDoc = $murni;
        } elseif ($requestedJenis === JenisDokumenApbdes::Perubahan->value && $perubahan !== null) {
            $selectedDoc = $perubahan;
        } else {
            // Prioritas tampilan: Perubahan bila sudah dibuat, selain itu Murni
            $selectedDoc = $perubahan ?? $murni;
        }

        if ($selectedDoc !== null) {
            $this->apbdesService->ensureFourteenStandardRows($selectedDoc);
            $selectedDoc->load('rincian');
            $summary = $this->apbdesService->calculateSummaryAndBalance($selectedDoc);
        } else {
            $summary = $this->emptySummary();
        }

        // Data perbandingan lintas tahun untuk Tab Grafik Multi-Tahun (prioritas Perubahan bila sudah ada, selain itu Murni)
        $allActiveDocs = Apbdes::query()
            ->with('rincian')
            ->orderBy('tahun_anggaran')
            ->get()
            ->groupBy('tahun_anggaran')
            ->map(function ($docs) {
                return $docs->first(function (Apbdes $d) {
                    $jv = $d->jenis_dokumen instanceof JenisDokumenApbdes
                        ? $d->jenis_dokumen->value
                        : (string) $d->jenis_dokumen;

                    return $jv === JenisDokumenApbdes::Perubahan->value;
                }) ?? $docs->first();
            })
            ->filter()
            ->values();

        $perbandinganLintasTahun = $allActiveDocs->map(function (Apbdes $doc) {
            $docSummary = $this->apbdesService->calculateSummaryAndBalance($doc);
            $jenisVal = $doc->jenis_dokumen instanceof JenisDokumenApbdes
                ? $doc->jenis_dokumen->value
                : (string) $doc->jenis_dokumen;

            return [
                'id' => $doc->id,
                'tahun_anggaran' => $doc->tahun_anggaran,
                'jenis_dokumen' => $jenisVal,
                'total_pagu_pendapatan' => $docSummary['total_pagu_pendapatan'],
                'total_realisasi_pendapatan' => $docSummary['total_realisasi_pendapatan'],
                'total_pagu_belanja' => $docSummary['total_pagu_belanja'],
                'total_realisasi_belanja' => $docSummary['total_realisasi_belanja'],
                'persentase_serapan_belanja' => $docSummary['persentase_serapan_belanja'],
            ];
        })->values();

        return Inertia::render('Apbdes/Index', [
            'tahun_anggaran' => $tahunAnggaran,
            'periode_tahun' => $this->tahunAnggaranService->resolveDetailForYear($tahunAnggaran),
            'has_dokumen' => $selectedDoc !== null,
            'dokumen_aktif' => $selectedDoc ? $this->transformDocument($selectedDoc) : null,
            'dokumen_murni' => $murni ? $this->transformDocument($murni) : null,
            'dokumen_perubahan' => $perubahan ? $this->transformDocument($perubahan) : null,
            'has_perubahan' => $perubahan !== null,
            'ringkasan' => $summary,
            'perbandingan_lintas_tahun' => $perbandinganLintasTahun,
        ]);
    }

    /**
     * Buat/inisialisasi dokumen APBDes Murni atau buat Perubahan (Clone & Freeze).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'tahun_anggaran' => ['required', 'integer', 'between:2000,2100'],
                'jenis_dokumen' => ['required', Rule::in(['murni', 'perubahan'])],
                'nomor_perdes' => ['nullable', 'string', 'max:100'],
                'tanggal_penetapan' => ['nullable', 'date'],
            ],
            [
                'tahun_anggaran.required' => 'Tahun anggaran wajib diisi.',
                'tahun_anggaran.between' => 'Tahun anggaran harus berada di antara 2000 dan 2100.',
                'jenis_dokumen.required' => 'Jenis dokumen APBDes wajib dipilih.',
                'jenis_dokumen.in' => 'Jenis dokumen harus murni atau perubahan.',
            ]
        );

        $tahun = (int) $validated['tahun_anggaran'];
        $jenis = (string) $validated['jenis_dokumen'];

        if ($jenis === JenisDokumenApbdes::Perubahan->value) {
            $this->apbdesService->createPerubahanCloneAndFreeze(
                $tahun,
                $request->user()?->id,
                $validated['nomor_perdes'] ?? null,
                $validated['tanggal_penetapan'] ?? null
            );

            return back()->with('notification', [
                'type' => 'success',
                'message' => "Dokumen APBDes Perubahan TA {$tahun} berhasil dibuat. Rincian awal telah disalin dari APBDes Murni dan dokumen Murni kini dikunci sebagai arsip.",
            ]);
        }

        $this->apbdesService->initializeMurni(
            $tahun,
            $request->user()?->id,
            $validated['nomor_perdes'] ?? null,
            $validated['tanggal_penetapan'] ?? null
        );

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Dokumen APBDes Murni TA {$tahun} beserta 14 pos baku berhasil disiapkan.",
        ]);
    }

    /**
     * Endpoint khusus pembuatan APBDes Perubahan (Clone & Freeze).
     */
    public function createPerubahan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_anggaran' => ['required', 'integer', 'between:2000,2100'],
            'nomor_perdes' => ['nullable', 'string', 'max:100'],
            'tanggal_penetapan' => ['nullable', 'date'],
        ]);

        $tahun = (int) $validated['tahun_anggaran'];

        $this->apbdesService->createPerubahanCloneAndFreeze(
            $tahun,
            $request->user()?->id,
            $validated['nomor_perdes'] ?? null,
            $validated['tanggal_penetapan'] ?? null
        );

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Dokumen APBDes Perubahan TA {$tahun} berhasil dibuat dan dokumen Murni telah dibekukan.",
        ]);
    }

    /**
     * Perbarui metadata dan/atau rincian pos anggaran pada dokumen APBDes secara atomik.
     * Menolak modifikasi pada dokumen is_terkunci = true.
     */
    public function update(Request $request, Apbdes $apbdes): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_perdes' => ['nullable', 'string', 'max:100'],
            'tanggal_penetapan' => ['nullable', 'date'],
            'rincian' => ['nullable', 'array'],
        ], [
            'nomor_perdes.max' => 'Nomor Peraturan Desa maksimal 100 karakter.',
            'tanggal_penetapan.date' => 'Format Tanggal Penetapan Perdes tidak valid.',
        ]);

        $metadata = [];
        if (array_key_exists('nomor_perdes', $validated)) {
            $metadata['nomor_perdes'] = $validated['nomor_perdes'];
        }
        if (array_key_exists('tanggal_penetapan', $validated)) {
            $metadata['tanggal_penetapan'] = $validated['tanggal_penetapan'];
        }

        $this->apbdesService->updateDocumentAndRincian(
            $apbdes,
            $metadata,
            ! empty($validated['rincian']) && is_array($validated['rincian']) ? $validated['rincian'] : null
        );

        return back()->with('notification', [
            'type' => 'success',
            'message' => 'Rincian anggaran APBDes berhasil disimpan.',
        ]);
    }

    /**
     * Perbarui satu baris rincian pos APBDes secara spesifik.
     */
    public function updateRincianRow(Request $request, ApbdesRincian $rincian): RedirectResponse
    {
        $validated = $request->validate([
            'pagu_anggaran' => ['required', 'integer', 'min:0'],
            'realisasi_tahap_1' => ['required', 'integer', 'min:0'],
            'realisasi_tahap_2' => ['required', 'integer', 'min:0'],
            'realisasi_tahap_3' => ['required', 'integer', 'min:0'],
        ], [
            'pagu_anggaran.min' => 'Pagu anggaran tidak boleh bernilai negatif.',
            'realisasi_tahap_1.min' => 'Realisasi Tahap I tidak boleh bernilai negatif.',
            'realisasi_tahap_2.min' => 'Realisasi Tahap II tidak boleh bernilai negatif.',
            'realisasi_tahap_3.min' => 'Realisasi Tahap III tidak boleh bernilai negatif.',
        ]);

        $this->apbdesService->updateSingleRincian($rincian, $validated);

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Pos anggaran \"{$rincian->nama_pos}\" berhasil diperbarui.",
        ]);
    }

    /**
     * Cetak / Unduh PDF Laporan Realisasi APBDes ukuran Kertas F4 Portrait.
     * Dapat diakses oleh Operator Desa maupun Kepala Desa.
     */
    public function cetakPdf(Request $request, ?Apbdes $apbdes = null): HttpResponse|RedirectResponse
    {
        $profilDesa = ProfilDesa::singleton();

        if ($apbdes === null) {
            $defaultTahun = (int) ($profilDesa?->tahun_anggaran_aktif ?? now()->year);
            $tahun = (int) ($request->input('tahun')
                ?? ($request->hasSession() ? $request->session()->get('filter_tahun', $defaultTahun) : $defaultTahun));
            $jenis = $request->input('jenis_dokumen');

            $query = Apbdes::query()->with('rincian')->where('tahun_anggaran', $tahun);
            if ($jenis) {
                $query->where('jenis_dokumen', $jenis);
            } else {
                $query->orderByRaw("CASE WHEN jenis_dokumen = 'perubahan' THEN 0 ELSE 1 END");
            }

            $apbdes = $query->first();

            if ($apbdes === null) {
                return redirect()
                    ->route('panel.apbdes.index', ['tahun' => $tahun])
                    ->with('notification', [
                        'type' => 'warning',
                        'message' => "Dokumen APBDes TA {$tahun} belum disiapkan sehingga laporan PDF belum dapat dicetak.",
                    ]);
            }
        } else {
            $apbdes->load('rincian');
        }

        $summary = $this->apbdesService->calculateSummaryAndBalance($apbdes);
        $kopLogoData = PdfService::resolveSingleKopLogoData($profilDesa, $request->query('logo_kop'));
        $periodeTahun = $this->tahunAnggaranService->resolvePeriodeLengkap((int) $apbdes->tahun_anggaran);

        $jenisVal = $apbdes->jenis_dokumen instanceof JenisDokumenApbdes
            ? $apbdes->jenis_dokumen->value
            : (string) $apbdes->jenis_dokumen;

        $filename = sprintf('Laporan_Realisasi_APBDes_%d_%s.pdf', $apbdes->tahun_anggaran, ucfirst($jenisVal));

        $pdf = PdfService::createF4Pdf('pdf.apbdes-realisasi', [
            ...$kopLogoData,
            'apbdes' => $apbdes,
            'summary' => $summary,
            'profilDesa' => $profilDesa,
            'periodeTahun' => $periodeTahun,
        ], 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Ringkasan kosong ketika tahun terpilih belum memiliki dokumen APBDes.
     *
     * @return array<string, mixed>
     */
    protected function emptySummary(): array
    {
        return [
            'total_pagu_pendapatan' => 0,
            'total_realisasi_pendapatan' => 0,
            'persentase_realisasi_pendapatan' => 0.0,
            'total_pagu_belanja' => 0,
            'total_realisasi_belanja' => 0,
            'sisa_anggaran_belanja' => 0,
            'persentase_serapan_belanja' => 0.0,
            'pagu_pembiayaan_penerimaan' => 0,
            'realisasi_pembiayaan_penerimaan' => 0,
            'pagu_pembiayaan_pengeluaran' => 0,
            'realisasi_pembiayaan_pengeluaran' => 0,
            'pembiayaan_netto_pagu' => 0,
            'pembiayaan_netto_realisasi' => 0,
            'ketersediaan_dana_pagu' => 0,
            'selisih_keseimbangan' => 0,
            'selisih_keseimbangan_pagu' => 0,
            'is_seimbang' => true,
            'is_pagu_seimbang' => true,
            'lima_bidang' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function transformDocument(Apbdes $doc): array
    {
        $doc->loadMissing('rincian');
        $jenisVal = $doc->jenis_dokumen instanceof JenisDokumenApbdes
            ? $doc->jenis_dokumen->value
            : (string) $doc->jenis_dokumen;

        return [
            'id' => $doc->id,
            'tahun_anggaran' => $doc->tahun_anggaran,
            'jenis_dokumen' => $jenisVal,
            'jenis_label' => $doc->jenis_dokumen instanceof JenisDokumenApbdes
                ? $doc->jenis_dokumen->label()
                : ($jenisVal === 'perubahan' ? 'APBDes Perubahan (P-APBDes)' : 'APBDes Awal (Murni)'),
            'is_terkunci' => (bool) $doc->is_terkunci,
            'nomor_perdes' => $doc->nomor_perdes,
            'tanggal_penetapan' => $doc->tanggal_penetapan?->format('Y-m-d'),
            'rincian' => $doc->rincian->map(function (ApbdesRincian $r) {
                $kelompokVal = $r->kelompok instanceof KelompokPosApbdes
                    ? $r->kelompok->value
                    : (string) $r->kelompok;
                $sisa = (int) $r->pagu_anggaran - (int) $r->total_realisasi;
                $persentase = (int) $r->pagu_anggaran > 0
                    ? round(((int) $r->total_realisasi / (int) $r->pagu_anggaran) * 100, 2)
                    : 0.0;

                return [
                    'id' => $r->id,
                    'apbdes_id' => $r->apbdes_id,
                    'kelompok' => $kelompokVal,
                    'kode_pos' => $r->kode_pos,
                    'nama_pos' => $r->nama_pos,
                    'pagu_anggaran' => (int) $r->pagu_anggaran,
                    'realisasi_tahap_1' => (int) $r->realisasi_tahap_1,
                    'realisasi_tahap_2' => (int) $r->realisasi_tahap_2,
                    'realisasi_tahap_3' => (int) $r->realisasi_tahap_3,
                    'total_realisasi' => (int) $r->total_realisasi,
                    'sisa_anggaran' => $sisa,
                    'persentase' => $persentase,
                    'urutan' => (int) $r->urutan,
                ];
            })->values(),
        ];
    }

    protected function resolveLogoBase64(?ProfilDesa $profilDesa): ?string
    {
        return PdfService::resolveLogoBase64($profilDesa);
    }
}
