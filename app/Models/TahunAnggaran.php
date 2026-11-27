<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class TahunAnggaran extends Model
{
    protected $table = 'tahun_anggaran';

    protected $fillable = [
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    /**
     * @var array<int, string>
     */
    private const BULAN_PENDEK = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agt',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * @var array<int, string>
     */
    private const BULAN_LENGKAP = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderByDesc('tahun');
    }

    /**
     * Format rentang tanggal ringkas Indonesia untuk Topbar/Badge/Dropdown.
     * Contoh: "1 Jan – 31 Des 2026" atau "1 Jul 2026 – 30 Jun 2027".
     */
    public function periodeLabel(): string
    {
        return self::formatPeriodeRingkas(
            $this->tanggal_mulai ?? Carbon::create($this->tahun, 1, 1),
            $this->tanggal_selesai ?? Carbon::create($this->tahun, 12, 31)
        );
    }

    /**
     * Format rentang tanggal formal Indonesia untuk Header Halaman & PDF F4.
     * Contoh: "1 Januari 2026 s/d 31 Desember 2026".
     */
    public function periodeLengkap(): string
    {
        return self::formatPeriodeLengkap(
            $this->tanggal_mulai ?? Carbon::create($this->tahun, 1, 1),
            $this->tanggal_selesai ?? Carbon::create($this->tahun, 12, 31)
        );
    }

    public static function formatPeriodeRingkas(Carbon $mulai, Carbon $selesai): string
    {
        $blnMulai = self::BULAN_PENDEK[$mulai->month] ?? $mulai->format('M');
        $blnSelesai = self::BULAN_PENDEK[$selesai->month] ?? $selesai->format('M');

        if ($mulai->year === $selesai->year) {
            return sprintf('%d %s – %d %s %d', $mulai->day, $blnMulai, $selesai->day, $blnSelesai, $selesai->year);
        }

        return sprintf(
            '%d %s %d – %d %s %d',
            $mulai->day,
            $blnMulai,
            $mulai->year,
            $selesai->day,
            $blnSelesai,
            $selesai->year
        );
    }

    public static function formatPeriodeLengkap(Carbon $mulai, Carbon $selesai): string
    {
        $blnMulai = self::BULAN_LENGKAP[$mulai->month] ?? $mulai->format('F');
        $blnSelesai = self::BULAN_LENGKAP[$selesai->month] ?? $selesai->format('F');

        return sprintf(
            '%d %s %d s/d %d %s %d',
            $mulai->day,
            $blnMulai,
            $mulai->year,
            $selesai->day,
            $blnSelesai,
            $selesai->year
        );
    }
}
