<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\SaveTahunAnggaranRequest;
use App\Models\TahunAnggaran;
use App\Services\TahunAnggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TahunAnggaranController extends Controller
{
    public function __construct(
        private readonly TahunAnggaranService $tahunAnggaranService,
    ) {}

    /**
     * Tab Pengaturan: Master Periode Tahun Anggaran (/panel/pengaturan/tahun-anggaran).
     */
    public function index(): Response
    {
        Gate::authorize('manage-village-settings');

        $rows = $this->tahunAnggaranService->allOrdered()->map(function (TahunAnggaran $row): array {
            $usage = $this->tahunAnggaranService->usageSummary((int) $row->tahun);

            return array_merge(
                $this->tahunAnggaranService->toFrontendArray($row),
                [
                    'usage' => $usage,
                    'can_delete' => ! $row->is_aktif && $usage['total'] === 0,
                ]
            );
        })->values()->all();

        $maxTahun = collect($rows)->max('tahun');
        $suggestedNextYear = is_numeric($maxTahun) ? ((int) $maxTahun + 1) : (int) now()->year;

        return Inertia::render('Pengaturan/TahunAnggaran', [
            'tahunAnggaranList' => $rows,
            'suggestedNextYear' => $suggestedNextYear,
        ]);
    }

    /**
     * Tambah periode Tahun Anggaran baru.
     */
    public function store(SaveTahunAnggaranRequest $request): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $record = $this->tahunAnggaranService->create($request->validated());

        if ($record->is_aktif && $request->hasSession()) {
            $request->session()->put('filter_tahun', (int) $record->tahun);
        }

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Periode Tahun Anggaran {$record->tahun} ({$record->periodeLabel()}) berhasil ditambahkan.",
        ]);
    }

    /**
     * Perbarui tanggal mulai, tanggal selesai, dan keterangan periode Tahun Anggaran.
     */
    public function update(SaveTahunAnggaranRequest $request, TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $updated = $this->tahunAnggaranService->update($tahunAnggaran, $request->validated());

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Periode Tahun Anggaran {$updated->tahun} diperbarui menjadi {$updated->periodeLabel()}.",
        ]);
    }

    /**
     * Tetapkan satu Tahun Anggaran sebagai Tahun Anggaran Aktif & sinkronkan ke Profil Desa.
     */
    public function activate(TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $active = $this->tahunAnggaranService->setActive($tahunAnggaran);

        if (request()->hasSession()) {
            request()->session()->put('filter_tahun', (int) $active->tahun);
        }

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Tahun Anggaran {$active->tahun} ({$active->periodeLabel()}) ditetapkan sebagai Tahun Anggaran Aktif.",
        ]);
    }

    /**
     * Hapus periode Tahun Anggaran arsip yang belum memiliki data terkait.
     */
    public function destroy(TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $tahun = (int) $tahunAnggaran->tahun;
        $this->tahunAnggaranService->delete($tahunAnggaran);

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Periode Tahun Anggaran {$tahun} berhasil dihapus.",
        ]);
    }
}
