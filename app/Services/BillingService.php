<?php

namespace App\Services;

use App\Enums\StatusTagihanLangganan;
use App\Models\LanggananWebsite;
use App\Models\TagihanLangganan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
    ) {}

    /**
     * Pastikan tepat 1 akun pengelola billing tersedia secara idempoten.
     */
    public function ensureOwnerAccount(
        ?string $email = null,
        ?string $password = null,
        ?string $name = null,
        bool $forcePasswordUpdate = false,
    ): User {
        $resolvedEmail = strtolower(trim((string) ($email ?: config('billing.owner_email', 'billing@tamarenja.desa.id'))));
        $resolvedName = trim((string) ($name ?: config('billing.owner_name', 'PaluStudioCode')));
        $resolvedPassword = (string) ($password ?: config('billing.owner_password', 'password'));

        return DB::transaction(function () use ($resolvedEmail, $resolvedName, $resolvedPassword, $forcePasswordUpdate): User {
            $owner = User::query()
                ->where('is_billing_owner', true)
                ->orderBy('id')
                ->first();

            if (! $owner) {
                $owner = User::query()->where('email', $resolvedEmail)->first();
            }

            if ($owner) {
                $owner->name = $resolvedName;
                $owner->email = $resolvedEmail;
                $owner->is_active = true;
                $owner->is_billing_owner = true;

                if ($forcePasswordUpdate) {
                    $owner->password = Hash::make($resolvedPassword);
                }

                $owner->save();
            } else {
                $owner = User::query()->create([
                    'name' => $resolvedName,
                    'email' => $resolvedEmail,
                    'password' => Hash::make($resolvedPassword),
                    'is_active' => true,
                    'is_billing_owner' => true,
                ]);
            }

            // Pastikan hanya tepat 1 akun pengelola billing yang aktif pada sistem
            User::query()
                ->where('is_billing_owner', true)
                ->where('id', '!=', $owner->id)
                ->update(['is_billing_owner' => false]);

            // Akun pengelola terisolasi dari 4 peran RBAC perangkat desa
            $owner->syncRoles([]);

            return $owner->fresh();
        });
    }

    /**
     * Ambil atau inisialisasi konfigurasi singleton langganan website tahunan.
     */
    public function getOrCreateSubscription(): LanggananWebsite
    {
        $existing = LanggananWebsite::singleton();

        if ($existing) {
            return $existing;
        }

        return LanggananWebsite::query()->create([
            'nama_paket' => (string) config('billing.default_package_name', 'Langganan Website Resmi Desa Tahunan'),
            'nominal_tahunan' => (int) config('billing.default_annual_fee', 2500000),
            'rincian_biaya_default' => config('billing.default_breakdown', []),
            'berlaku_mulai' => null,
            'berlaku_sampai' => null,
            'is_ditangguhkan' => false,
            'nama_bank' => (string) config('billing.default_bank_name', 'BNI'),
            'nomor_rekening' => (string) config('billing.default_bank_account', '1340480774'),
            'atas_nama_rekening' => (string) config('billing.default_bank_holder', 'DAMSIK'),
            'nama_pengelola' => (string) config('billing.owner_name', 'PaluStudioCode'),
            'no_wa_pengelola' => trim((string) config('billing.default_owner_whatsapp', '')) ?: null,
            'catatan_pembayaran' => (string) config('billing.default_payment_note'),
        ]);
    }

    /**
     * Buat tagihan tahunan perdana jika belum ada tagihan sama sekali.
     */
    public function ensureInitialAnnualInvoice(?User $actor = null, ?int $nominalOverride = null): TagihanLangganan
    {
        $existing = TagihanLangganan::query()->latest('id')->first();
        if ($existing) {
            return $existing;
        }

        $subscription = $this->getOrCreateSubscription();
        $mulai = now()->startOfDay();
        $selesai = $mulai->copy()->addYear()->subDay();
        $tahunMulai = (int) $mulai->year;
        $tahunSelesai = (int) $selesai->year;

        return $this->createAnnualInvoice([
            'tahun_periode' => $tahunMulai,
            'judul_tagihan' => "Langganan Website Desa Tamarenja Periode {$tahunMulai}/{$tahunSelesai}",
            'periode_mulai' => $mulai->format('Y-m-d'),
            'periode_selesai' => $selesai->format('Y-m-d'),
            'tanggal_jatuh_tempo' => $mulai->copy()->addDays(14)->format('Y-m-d'),
            'nominal' => $nominalOverride ?? (int) $subscription->nominal_tahunan,
            'rincian_biaya' => $subscription->resolvedRincianBiayaDefault(),
        ], $actor);
    }

    /**
     * Periksa apakah website (portal publik & panel desa) boleh diakses saat ini.
     */
    public function isWebsiteAccessible(?Carbon $tanggal = null): bool
    {
        if (! config('billing.enforced', true)) {
            return true;
        }

        try {
            if (! Schema::hasTable('langganan_website')) {
                return true;
            }

            $subscription = LanggananWebsite::singleton();

            if (! $subscription) {
                return false;
            }

            return $subscription->isAktifPada($tanggal);
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * Ringkasan status langganan non-sensitif untuk shared props Inertia & tampilan halaman.
     *
     * @return array<string, mixed>
     */
    public function resolveSummary(?Carbon $tanggal = null): array
    {
        $isEnforced = (bool) config('billing.enforced', true);

        try {
            if (! Schema::hasTable('langganan_website') || ! Schema::hasTable('tagihan_langganan')) {
                return $this->fallbackActiveSummary($isEnforced);
            }

            $subscription = LanggananWebsite::singleton();
            $isActive = ! $isEnforced || ($subscription !== null && $subscription->isAktifPada($tanggal));
            $sisaHari = $subscription?->sisaHari($tanggal);
            $reminderDays = (int) config('billing.reminder_days', 30);

            $activeInvoice = TagihanLangganan::query()
                ->belumLunas()
                ->orderByRaw("CASE status WHEN 'menunggu_konfirmasi' THEN 1 WHEN 'ditolak' THEN 2 ELSE 3 END")
                ->orderByDesc('tahun_periode')
                ->orderByDesc('id')
                ->first();

            $menungguCount = TagihanLangganan::query()->menungguKonfirmasi()->count();

            $statusCode = 'aktif';
            $statusLabel = 'Layanan Aktif';

            if ($subscription?->is_ditangguhkan) {
                $statusCode = 'ditangguhkan';
                $statusLabel = 'Layanan Ditangguhkan';
            } elseif (! $isActive) {
                if ($activeInvoice?->status === StatusTagihanLangganan::MenungguKonfirmasi) {
                    $statusCode = 'menunggu_konfirmasi';
                    $statusLabel = 'Menunggu Konfirmasi Pembayaran';
                } elseif ($activeInvoice?->status === StatusTagihanLangganan::Ditolak) {
                    $statusCode = 'ditolak';
                    $statusLabel = 'Bukti Transfer Ditolak';
                } elseif ($subscription?->berlaku_sampai !== null) {
                    $statusCode = 'kedaluwarsa';
                    $statusLabel = 'Masa Aktif Tahunan Berakhir';
                } else {
                    $statusCode = 'belum_aktif';
                    $statusLabel = 'Menunggu Pembayaran Aktivasi';
                }
            } elseif ($sisaHari !== null && $sisaHari <= $reminderDays) {
                $statusCode = 'akan_berakhir';
                $statusLabel = 'Masa Aktif Segera Berakhir';
            }

            return [
                'is_enforced' => $isEnforced,
                'is_active' => $isActive,
                'is_ditangguhkan' => (bool) ($subscription?->is_ditangguhkan ?? false),
                'status_code' => $statusCode,
                'status_label' => $statusLabel,
                'berlaku_mulai' => $subscription?->berlaku_mulai?->format('Y-m-d'),
                'berlaku_sampai' => $subscription?->berlaku_sampai?->format('Y-m-d'),
                'sisa_hari' => $sisaHari,
                'is_expiring_soon' => $isActive && $sisaHari !== null && $sisaHari <= $reminderDays,
                'has_unpaid_invoice' => $activeInvoice !== null,
                'menunggu_konfirmasi_count' => $menungguCount,
                'active_invoice_id' => $activeInvoice?->id,
                'active_invoice_number' => $activeInvoice?->nomor_invoice,
            ];
        } catch (\Throwable) {
            return $this->fallbackActiveSummary($isEnforced);
        }
    }

    /**
     * Buat tagihan langganan tahunan baru dengan penomoran invoice unik & aman konkurensi.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAnnualInvoice(array $data, ?User $actor = null): TagihanLangganan
    {
        $subscription = $this->getOrCreateSubscription();

        $periodeMulai = Carbon::parse($data['periode_mulai'])->startOfDay();
        $periodeSelesai = ! empty($data['periode_selesai'])
            ? Carbon::parse($data['periode_selesai'])->startOfDay()
            : $periodeMulai->copy()->addYear()->subDay();
        $jatuhTempo = ! empty($data['tanggal_jatuh_tempo'])
            ? Carbon::parse($data['tanggal_jatuh_tempo'])->startOfDay()
            : $periodeMulai->copy()->addDays(14);
        $tahunPeriode = (int) ($data['tahun_periode'] ?? $periodeMulai->year);
        $nominal = (int) ($data['nominal'] ?? $subscription->nominal_tahunan);

        $rincianBiaya = array_key_exists('rincian_biaya', $data) && is_array($data['rincian_biaya'])
            ? $this->normalizeBreakdown($data['rincian_biaya'])
            : $subscription->resolvedRincianBiayaDefault();

        return DB::transaction(function () use (
            $data,
            $tahunPeriode,
            $periodeMulai,
            $periodeSelesai,
            $jatuhTempo,
            $nominal,
            $rincianBiaya,
            $actor
        ): TagihanLangganan {
            $nomorInvoice = $this->generateInvoiceNumber($tahunPeriode);

            return TagihanLangganan::query()->create([
                'nomor_invoice' => $nomorInvoice,
                'tahun_periode' => $tahunPeriode,
                'judul_tagihan' => trim((string) ($data['judul_tagihan'] ?? "Langganan Website Desa Tamarenja Periode {$tahunPeriode}")),
                'periode_mulai' => $periodeMulai->format('Y-m-d'),
                'periode_selesai' => $periodeSelesai->format('Y-m-d'),
                'tanggal_jatuh_tempo' => $jatuhTempo->format('Y-m-d'),
                'nominal' => $nominal,
                'rincian_biaya' => $rincianBiaya,
                'status' => StatusTagihanLangganan::BelumDibayar,
                'catatan_pengelola' => isset($data['catatan_pengelola']) && trim((string) $data['catatan_pengelola']) !== ''
                    ? trim((string) $data['catatan_pengelola'])
                    : null,
                'created_by' => $actor?->id,
            ]);
        });
    }

    /**
     * Perbarui detail tagihan yang belum lunas.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateInvoice(TagihanLangganan $tagihan, array $data): TagihanLangganan
    {
        if ($tagihan->isLunas()) {
            throw ValidationException::withMessages([
                'tagihan' => 'Tagihan yang sudah dikonfirmasi lunas tidak dapat diubah lagi.',
            ]);
        }

        $periodeMulai = Carbon::parse($data['periode_mulai'])->startOfDay();
        $periodeSelesai = ! empty($data['periode_selesai'])
            ? Carbon::parse($data['periode_selesai'])->startOfDay()
            : $periodeMulai->copy()->addYear()->subDay();
        $jatuhTempo = Carbon::parse($data['tanggal_jatuh_tempo'])->startOfDay();

        $rincianBiaya = array_key_exists('rincian_biaya', $data) && is_array($data['rincian_biaya'])
            ? $this->normalizeBreakdown($data['rincian_biaya'])
            : $tagihan->resolvedRincianBiaya();

        $tagihan->update([
            'tahun_periode' => (int) ($data['tahun_periode'] ?? $periodeMulai->year),
            'judul_tagihan' => trim((string) $data['judul_tagihan']),
            'periode_mulai' => $periodeMulai->format('Y-m-d'),
            'periode_selesai' => $periodeSelesai->format('Y-m-d'),
            'tanggal_jatuh_tempo' => $jatuhTempo->format('Y-m-d'),
            'nominal' => (int) $data['nominal'],
            'rincian_biaya' => $rincianBiaya,
            'catatan_pengelola' => isset($data['catatan_pengelola']) && trim((string) $data['catatan_pengelola']) !== ''
                ? trim((string) $data['catatan_pengelola'])
                : null,
        ]);

        return $tagihan->fresh();
    }

    /**
     * Hapus tagihan yang belum lunas beserta berkas bukti transfer privatnya bila ada.
     */
    public function deleteInvoice(TagihanLangganan $tagihan): void
    {
        if ($tagihan->isLunas()) {
            throw ValidationException::withMessages([
                'tagihan' => 'Tagihan yang sudah lunas tidak dapat dihapus demi arsip pembayaran.',
            ]);
        }

        $oldPath = $tagihan->bukti_transfer_path;
        $tagihan->delete();

        if ($oldPath && Storage::disk('private')->exists($oldPath)) {
            Storage::disk('private')->delete($oldPath);
        }
    }

    /**
     * Simpan bukti transfer manual yang diunggah Kantor Desa ke private disk.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitTransferProof(TagihanLangganan $tagihan, array $data, UploadedFile $file): TagihanLangganan
    {
        if (! $tagihan->bisaUnggahBukti()) {
            throw ValidationException::withMessages([
                'bukti_transfer' => $tagihan->isLunas()
                    ? 'Tagihan ini sudah dikonfirmasi lunas.'
                    : 'Bukti transfer untuk tagihan ini sedang menunggu konfirmasi dari pengelola.',
            ]);
        }

        [$storedPath, $storedMime] = $this->storePrivateProofFile($file, (int) $tagihan->tahun_periode);
        $oldPath = null;

        try {
            $updated = DB::transaction(function () use ($tagihan, $data, $storedPath, $storedMime, &$oldPath): TagihanLangganan {
                /** @var TagihanLangganan $locked */
                $locked = TagihanLangganan::query()->lockForUpdate()->findOrFail($tagihan->id);

                if (! $locked->bisaUnggahBukti()) {
                    throw ValidationException::withMessages([
                        'bukti_transfer' => 'Status tagihan telah berubah dan tidak dapat menerima unggahan baru saat ini.',
                    ]);
                }

                $oldPath = $locked->bukti_transfer_path;

                $locked->update([
                    'nama_pengirim' => trim((string) $data['nama_pengirim']),
                    'bank_pengirim' => isset($data['bank_pengirim']) && trim((string) $data['bank_pengirim']) !== ''
                        ? trim((string) $data['bank_pengirim'])
                        : null,
                    'tanggal_transfer' => Carbon::parse($data['tanggal_transfer'])->format('Y-m-d'),
                    'nominal_transfer' => (int) ($data['nominal_transfer'] ?? $locked->nominal),
                    'catatan_desa' => isset($data['catatan_desa']) && trim((string) $data['catatan_desa']) !== ''
                        ? trim((string) $data['catatan_desa'])
                        : null,
                    'bukti_transfer_path' => $storedPath,
                    'bukti_transfer_mime' => $storedMime,
                    'diunggah_pada' => now(),
                    'status' => StatusTagihanLangganan::MenungguKonfirmasi,
                    'alasan_penolakan' => null,
                ]);

                return $locked->fresh();
            });
        } catch (\Throwable $e) {
            if ($storedPath && Storage::disk('private')->exists($storedPath)) {
                Storage::disk('private')->delete($storedPath);
            }
            throw $e;
        }

        if ($oldPath && $oldPath !== $storedPath && Storage::disk('private')->exists($oldPath)) {
            Storage::disk('private')->delete($oldPath);
        }

        return $updated;
    }

    /**
     * Konfirmasi pembayaran oleh 1 akun pengelola -> status Lunas & website aktif 1 tahun.
     */
    public function approvePayment(TagihanLangganan $tagihan, User $approver, ?string $catatan = null): TagihanLangganan
    {
        return DB::transaction(function () use ($tagihan, $approver, $catatan): TagihanLangganan {
            /** @var TagihanLangganan $locked */
            $locked = TagihanLangganan::query()->lockForUpdate()->findOrFail($tagihan->id);

            if ($locked->isLunas()) {
                throw ValidationException::withMessages([
                    'tagihan' => 'Pembayaran untuk tagihan ini sudah dikonfirmasi sebelumnya.',
                ]);
            }

            $locked->update([
                'status' => StatusTagihanLangganan::Lunas,
                'dikonfirmasi_oleh' => $approver->id,
                'dikonfirmasi_pada' => now(),
                'alasan_penolakan' => null,
                'catatan_pengelola' => $catatan !== null && trim($catatan) !== ''
                    ? trim($catatan)
                    : $locked->catatan_pengelola,
            ]);

            $subscription = $this->getOrCreateSubscription();

            $nextStart = $subscription->berlaku_mulai ?? $locked->periode_mulai;
            $nextEnd = $locked->periode_selesai;

            if ($subscription->berlaku_sampai && $subscription->berlaku_sampai->gt($nextEnd)) {
                $nextEnd = $subscription->berlaku_sampai;
            }

            $subscription->update([
                'berlaku_mulai' => $nextStart?->format('Y-m-d'),
                'berlaku_sampai' => $nextEnd?->format('Y-m-d'),
                'is_ditangguhkan' => false,
            ]);

            return $locked->fresh(['konfirmator']);
        });
    }

    /**
     * Tolak bukti transfer agar pihak desa dapat mengunggah ulang bukti yang valid.
     */
    public function rejectPayment(TagihanLangganan $tagihan, User $approver, string $alasan): TagihanLangganan
    {
        return DB::transaction(function () use ($tagihan, $approver, $alasan): TagihanLangganan {
            /** @var TagihanLangganan $locked */
            $locked = TagihanLangganan::query()->lockForUpdate()->findOrFail($tagihan->id);

            if ($locked->isLunas()) {
                throw ValidationException::withMessages([
                    'tagihan' => 'Tagihan yang sudah lunas tidak dapat ditolak.',
                ]);
            }

            $locked->update([
                'status' => StatusTagihanLangganan::Ditolak,
                'alasan_penolakan' => trim($alasan),
                'dikonfirmasi_oleh' => $approver->id,
                'dikonfirmasi_pada' => now(),
            ]);

            return $locked->fresh(['konfirmator']);
        });
    }

    /**
     * Perbarui pengaturan rekening tujuan transfer, tarif tahunan, dan status layanan.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data): LanggananWebsite
    {
        $subscription = $this->getOrCreateSubscription();

        $rincianDefault = array_key_exists('rincian_biaya_default', $data) && is_array($data['rincian_biaya_default'])
            ? $this->normalizeBreakdown($data['rincian_biaya_default'])
            : $subscription->resolvedRincianBiayaDefault();

        $subscription->update([
            'nama_paket' => trim((string) ($data['nama_paket'] ?? $subscription->nama_paket)),
            'nominal_tahunan' => (int) ($data['nominal_tahunan'] ?? $subscription->nominal_tahunan),
            'rincian_biaya_default' => $rincianDefault,
            'nama_bank' => trim((string) ($data['nama_bank'] ?? $subscription->nama_bank)),
            'nomor_rekening' => trim((string) ($data['nomor_rekening'] ?? $subscription->nomor_rekening)),
            'atas_nama_rekening' => trim((string) ($data['atas_nama_rekening'] ?? $subscription->atas_nama_rekening)),
            'nama_pengelola' => isset($data['nama_pengelola']) && trim((string) $data['nama_pengelola']) !== ''
                ? trim((string) $data['nama_pengelola'])
                : null,
            'no_wa_pengelola' => isset($data['no_wa_pengelola']) && trim((string) $data['no_wa_pengelola']) !== ''
                ? trim((string) $data['no_wa_pengelola'])
                : null,
            'catatan_pembayaran' => isset($data['catatan_pembayaran']) && trim((string) $data['catatan_pembayaran']) !== ''
                ? trim((string) $data['catatan_pembayaran'])
                : null,
        ]);

        return $subscription->fresh();
    }

    /**
     * Format data tagihan aman untuk publik (tanpa URL/path bukti transfer privat).
     *
     * @return array<string, mixed>
     */
    public function toPublicInvoiceArray(TagihanLangganan $tagihan): array
    {
        return [
            'id' => $tagihan->id,
            'nomor_invoice' => $tagihan->nomor_invoice,
            'tahun_periode' => (int) $tagihan->tahun_periode,
            'judul_tagihan' => $tagihan->judul_tagihan,
            'periode_mulai' => $tagihan->periode_mulai?->format('Y-m-d'),
            'periode_selesai' => $tagihan->periode_selesai?->format('Y-m-d'),
            'tanggal_jatuh_tempo' => $tagihan->tanggal_jatuh_tempo?->format('Y-m-d'),
            'nominal' => (int) $tagihan->nominal,
            'rincian_biaya' => $tagihan->resolvedRincianBiaya(),
            'status' => $tagihan->status->value,
            'status_label' => $tagihan->status->label(),
            'status_variant' => $tagihan->status->badgeVariant(),
            'bisa_unggah_bukti' => $tagihan->bisaUnggahBukti(),
            'has_bukti_transfer' => $tagihan->hasBuktiTransfer(),
            'nama_pengirim' => $tagihan->nama_pengirim,
            'bank_pengirim' => $tagihan->bank_pengirim,
            'tanggal_transfer' => $tagihan->tanggal_transfer?->format('Y-m-d'),
            'nominal_transfer' => $tagihan->nominal_transfer !== null ? (int) $tagihan->nominal_transfer : null,
            'catatan_desa' => $tagihan->catatan_desa,
            'diunggah_pada' => $tagihan->diunggah_pada?->toIso8601String(),
            'dikonfirmasi_pada' => $tagihan->dikonfirmasi_pada?->toIso8601String(),
            'alasan_penolakan' => $tagihan->alasan_penolakan,
            'catatan_pengelola' => $tagihan->catatan_pengelola,
            'invoice_download_url' => $tagihan->isLunas()
                ? route('publik.tagihan.invoice', ['tagihan' => $tagihan->id], false)
                : null,
        ];
    }

    /**
     * Format data tagihan lengkap untuk panel 1 akun pengelola (termasuk URL stream bukti privat).
     *
     * @return array<string, mixed>
     */
    public function toAdminInvoiceArray(TagihanLangganan $tagihan): array
    {
        return [
            ...$this->toPublicInvoiceArray($tagihan),
            'bukti_transfer_mime' => $tagihan->bukti_transfer_mime,
            'bukti_transfer_url' => $tagihan->hasBuktiTransfer()
                ? route('billing.tagihan.bukti', ['tagihan' => $tagihan->id], false)
                : null,
            'dikonfirmasi_oleh_nama' => $tagihan->konfirmator?->name,
            'created_at' => $tagihan->created_at?->toIso8601String(),
        ];
    }

    /**
     * Format data konfigurasi langganan & rekening tujuan transfer.
     *
     * @return array<string, mixed>
     */
    public function toSubscriptionArray(LanggananWebsite $subscription): array
    {
        return [
            'id' => $subscription->id,
            'nama_paket' => $subscription->nama_paket,
            'nominal_tahunan' => (int) $subscription->nominal_tahunan,
            'rincian_biaya_default' => $subscription->resolvedRincianBiayaDefault(),
            'berlaku_mulai' => $subscription->berlaku_mulai?->format('Y-m-d'),
            'berlaku_sampai' => $subscription->berlaku_sampai?->format('Y-m-d'),
            'is_ditangguhkan' => (bool) $subscription->is_ditangguhkan,
            'nama_bank' => $subscription->nama_bank,
            'nomor_rekening' => $subscription->nomor_rekening,
            'atas_nama_rekening' => $subscription->atas_nama_rekening,
            'nama_pengelola' => $subscription->nama_pengelola,
            'no_wa_pengelola' => $subscription->no_wa_pengelola,
            'catatan_pembayaran' => $subscription->catatan_pembayaran,
        ];
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<array{label: string, nominal: ?int, keterangan: ?string}>
     */
    public function normalizeBreakdown(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $rawNominal = $item['nominal'] ?? null;
            $nominal = ($rawNominal !== null && $rawNominal !== '' && is_numeric($rawNominal))
                ? max(0, (int) $rawNominal)
                : null;
            $keterangan = isset($item['keterangan']) && trim((string) $item['keterangan']) !== ''
                ? trim((string) $item['keterangan'])
                : null;

            $normalized[] = [
                'label' => $label,
                'nominal' => $nominal,
                'keterangan' => $keterangan,
            ];
        }

        return $normalized;
    }

    private function generateInvoiceNumber(int $tahun): string
    {
        $prefix = "INV-TMR-{$tahun}-";

        $existingNumbers = TagihanLangganan::query()
            ->where('nomor_invoice', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('nomor_invoice');

        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            $suffix = (int) Str::after((string) $num, $prefix);
            if ($suffix > $maxSeq) {
                $maxSeq = $suffix;
            }
        }

        return $prefix.str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function storePrivateProofFile(UploadedFile $file, int $tahun): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        $directory = "billing/bukti/{$tahun}";

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            try {
                $path = $this->imageUploadService->uploadFieldPhoto(
                    file: $file,
                    directory: $directory,
                    format: 'webp',
                    maxWidth: 1600,
                    quality: 82,
                    disk: 'private',
                );

                return [$path, 'image/webp'];
            } catch (\Throwable) {
                // Fallback simpan berkas asli jika driver gambar tidak memproses file uji minimal
            }
        }

        $filename = Str::uuid().'.'.$extension;
        $storedPath = Storage::disk('private')->putFileAs($directory, $file, $filename);

        return [(string) $storedPath, $mime];
    }

    /**
     * Konversi nominal integer rupiah menjadi kalimat terbilang formal berbahasa Indonesia.
     */
    public function terbilangRupiah(int $nominal): string
    {
        if ($nominal === 0) {
            return 'Nol Rupiah';
        }

        $prefix = $nominal < 0 ? 'Minus ' : '';
        $words = trim(preg_replace('/\s+/', ' ', $this->terbilang(abs($nominal))) ?? '');

        return $prefix.ucwords($words).' Rupiah';
    }

    private function terbilang(int $nilai): string
    {
        $satuan = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima',
            'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
        ];

        if ($nilai < 12) {
            return $satuan[$nilai];
        }

        if ($nilai < 20) {
            return $this->terbilang($nilai - 10).' belas';
        }

        if ($nilai < 100) {
            return trim($this->terbilang(intdiv($nilai, 10)).' puluh '.$this->terbilang($nilai % 10));
        }

        if ($nilai < 200) {
            return trim('seratus '.$this->terbilang($nilai - 100));
        }

        if ($nilai < 1000) {
            return trim($this->terbilang(intdiv($nilai, 100)).' ratus '.$this->terbilang($nilai % 100));
        }

        if ($nilai < 2000) {
            return trim('seribu '.$this->terbilang($nilai - 1000));
        }

        if ($nilai < 1000000) {
            return trim($this->terbilang(intdiv($nilai, 1000)).' ribu '.$this->terbilang($nilai % 1000));
        }

        if ($nilai < 1000000000) {
            return trim($this->terbilang(intdiv($nilai, 1000000)).' juta '.$this->terbilang($nilai % 1000000));
        }

        if ($nilai < 1000000000000) {
            return trim($this->terbilang(intdiv($nilai, 1000000000)).' miliar '.$this->terbilang($nilai % 1000000000));
        }

        return trim($this->terbilang(intdiv($nilai, 1000000000000)).' triliun '.$this->terbilang($nilai % 1000000000000));
    }

    /**
     * @return array<string, mixed>
     */
    private function fallbackActiveSummary(bool $isEnforced): array
    {
        return [
            'is_enforced' => $isEnforced,
            'is_active' => true,
            'is_ditangguhkan' => false,
            'status_code' => 'aktif',
            'status_label' => 'Layanan Aktif',
            'berlaku_mulai' => null,
            'berlaku_sampai' => null,
            'sisa_hari' => null,
            'is_expiring_soon' => false,
            'has_unpaid_invoice' => false,
            'menunggu_konfirmasi_count' => 0,
            'active_invoice_id' => null,
            'active_invoice_number' => null,
        ];
    }
}
