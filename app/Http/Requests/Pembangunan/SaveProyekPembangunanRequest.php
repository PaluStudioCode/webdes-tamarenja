<?php

namespace App\Http\Requests\Pembangunan;

use App\Enums\SumberDanaProyek;
use App\Models\ProyekPembangunan;
use App\Services\TahunAnggaranService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProyekPembangunanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_pembangunan') ?? false;
    }

    protected function prepareForValidation(): void
    {
        app(TahunAnggaranService::class)->ensureInitialized();

        if (! $this->has('realisasi_anggaran') || $this->input('realisasi_anggaran') === '') {
            $this->merge(['realisasi_anggaran' => 0]);
        }

        $routeProyek = $this->route('proyek');
        $existing = $routeProyek instanceof ProyekPembangunan ? $routeProyek : null;

        $hasFoto100 = $this->hasFile('foto_100')
            || filled($existing?->foto_100_path)
            || filled($this->input('foto_100_path'));

        $hasFoto50 = $this->hasFile('foto_50')
            || filled($existing?->foto_50_path)
            || filled($this->input('foto_50_path'));

        $hasFoto0 = $this->hasFile('foto_0')
            || filled($existing?->foto_0_path)
            || filled($this->input('foto_0_path'));

        $computedProgres = 0;
        if ($hasFoto100) {
            $computedProgres = 100;
        } elseif ($hasFoto50) {
            $computedProgres = 50;
        } elseif ($hasFoto0) {
            $computedProgres = 0;
        }

        $this->merge([
            'progres_fisik' => $this->filled('progres_fisik')
                ? (int) $this->input('progres_fisik')
                : $computedProgres,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun_anggaran' => ['required', 'integer', 'between:2020,2100', Rule::exists('tahun_anggaran', 'tahun')],
            'nama_kegiatan' => ['required', 'string', 'max:200'],
            'lokasi_dusun' => ['required', 'string', 'max:150'],
            'pagu_anggaran' => ['required', 'integer', 'min:1'],
            'realisasi_anggaran' => ['required', 'integer', 'min:0', 'lte:pagu_anggaran'],
            'sumber_dana' => ['required', Rule::enum(SumberDanaProyek::class)],
            'volume_fisik' => ['nullable', 'string', 'max:150'],
            'waktu_pelaksanaan' => ['nullable', 'string', 'max:100'],
            'pelaksana_kegiatan' => ['nullable', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'progres_fisik' => ['nullable', 'integer', 'between:0,100'],
            'catatan_kendala' => ['nullable', 'string', 'max:2000'],
            'foto_0' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:3072',
            ],
            'foto_50' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:3072',
            ],
            'foto_100' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:3072',
            ],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun_anggaran.required' => 'Tahun anggaran proyek wajib diisi.',
            'tahun_anggaran.exists' => 'Tahun anggaran proyek belum terdaftar di Master Periode Tahun Anggaran.',
            'nama_kegiatan.required' => 'Nama kegiatan proyek fisik wajib diisi.',
            'lokasi_dusun.required' => 'Lokasi dusun wajib diisi.',
            'pagu_anggaran.required' => 'Pagu anggaran wajib diisi.',
            'pagu_anggaran.min' => 'Pagu anggaran harus lebih besar dari Rp 0.',
            'realisasi_anggaran.lte' => 'Realisasi anggaran tidak boleh melebihi Pagu Anggaran.',
            'sumber_dana.required' => 'Sumber dana proyek wajib dipilih.',
            'progres_fisik.between' => 'Progres fisik harus berada di antara 0% sampai 100%.',
            'latitude.between' => 'Koordinat lintang (latitude) harus berada di antara -90 sampai 90.',
            'longitude.between' => 'Koordinat bujur (longitude) harus berada di antara -180 sampai 180.',
            'foto_0.max' => 'Ukuran foto kondisi awal (0%) maksimal 3 MB.',
            'foto_50.max' => 'Ukuran foto pengerjaan (50%) maksimal 3 MB.',
            'foto_100.max' => 'Ukuran foto akhir (100%) maksimal 3 MB.',
        ];
    }
}
