<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class LanggananWebsite extends Model
{
    use HasFactory;

    protected $table = 'langganan_website';

    protected $fillable = [
        'nama_paket',
        'nominal_tahunan',
        'rincian_biaya_default',
        'berlaku_mulai',
        'berlaku_sampai',
        'is_ditangguhkan',
        'nama_bank',
        'nomor_rekening',
        'atas_nama_rekening',
        'nama_pengelola',
        'no_wa_pengelola',
        'catatan_pembayaran',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_tahunan' => 'integer',
            'rincian_biaya_default' => 'array',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
            'is_ditangguhkan' => 'boolean',
        ];
    }

    public static function singleton(): ?self
    {
        return self::query()->orderBy('id')->first();
    }

    /**
     * Rincian biaya bawaan paket tahunan (fallback ke config bila belum disimpan di DB).
     *
     * @return list<array{label: string, nominal: ?int, keterangan: ?string}>
     */
    public function resolvedRincianBiayaDefault(): array
    {
        $stored = is_array($this->rincian_biaya_default) ? $this->rincian_biaya_default : [];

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

    public function isAktifPada(?Carbon $tanggal = null): bool
    {
        if ($this->is_ditangguhkan) {
            return false;
        }

        if (! $this->berlaku_sampai) {
            return false;
        }

        $acuan = ($tanggal ?? now())->copy()->startOfDay();

        return $acuan->lte($this->berlaku_sampai->copy()->startOfDay());
    }

    public function sisaHari(?Carbon $tanggal = null): ?int
    {
        if (! $this->berlaku_sampai) {
            return null;
        }

        $acuan = ($tanggal ?? now())->copy()->startOfDay();
        $akhir = $this->berlaku_sampai->copy()->startOfDay();

        return (int) $acuan->diffInDays($akhir, false);
    }
}
