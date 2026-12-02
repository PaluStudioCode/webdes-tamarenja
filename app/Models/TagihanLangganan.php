<?php

namespace App\Models;

use App\Enums\StatusTagihanLangganan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanLangganan extends Model
{
    use HasFactory;

    protected $table = 'tagihan_langganan';

    protected $fillable = [
        'nomor_invoice',
        'tahun_periode',
        'judul_tagihan',
        'periode_mulai',
        'periode_selesai',
        'tanggal_jatuh_tempo',
        'nominal',
        'rincian_biaya',
        'status',
        'nama_pengirim',
        'bank_pengirim',
        'tanggal_transfer',
        'nominal_transfer',
        'catatan_desa',
        'bukti_transfer_path',
        'bukti_transfer_mime',
        'diunggah_pada',
        'dikonfirmasi_oleh',
        'dikonfirmasi_pada',
        'alasan_penolakan',
        'catatan_pengelola',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_periode' => 'integer',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'nominal' => 'integer',
            'rincian_biaya' => 'array',
            'status' => StatusTagihanLangganan::class,
            'tanggal_transfer' => 'date',
            'nominal_transfer' => 'integer',
            'diunggah_pada' => 'datetime',
            'dikonfirmasi_pada' => 'datetime',
        ];
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query->whereIn('status', [
            StatusTagihanLangganan::BelumDibayar->value,
            StatusTagihanLangganan::MenungguKonfirmasi->value,
            StatusTagihanLangganan::Ditolak->value,
        ]);
    }

    public function scopeMenungguKonfirmasi(Builder $query): Builder
    {
        return $query->where('status', StatusTagihanLangganan::MenungguKonfirmasi->value);
    }

    public function bisaUnggahBukti(): bool
    {
        return in_array($this->status, [
            StatusTagihanLangganan::BelumDibayar,
            StatusTagihanLangganan::Ditolak,
        ], true);
    }

    public function isLunas(): bool
    {
        return $this->status === StatusTagihanLangganan::Lunas;
    }

    public function hasBuktiTransfer(): bool
    {
        return is_string($this->bukti_transfer_path) && trim($this->bukti_transfer_path) !== '';
    }

    /**
     * @return list<array{label: string, nominal: ?int, keterangan: ?string}>
     */
    public function resolvedRincianBiaya(): array
    {
        $stored = is_array($this->rincian_biaya) ? $this->rincian_biaya : [];

        if (count($stored) > 0) {
            return array_values(array_map(
                static fn (array $item): array => [
                    'label' => trim((string) ($item['label'] ?? '')),
                    'nominal' => isset($item['nominal']) && $item['nominal'] !== '' && $item['nominal'] !== null
                        ? (int) $item['nominal']
                        : null,
                    'keterangan' => isset($item['keterangan']) && trim((string) $item['keterangan']) !== ''
                        ? trim((string) $item['keterangan'])
                        : null,
                ],
                array_filter($stored, static fn ($item): bool => is_array($item) && trim((string) ($item['label'] ?? '')) !== ''),
            ));
        }

        return config('billing.default_breakdown', []);
    }
}
