<?php

namespace App\Http\Requests\Kependudukan;

use App\Enums\StatusKesejahteraan;
use App\Models\KartuKeluarga;
use App\Support\KartuKeluargaOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKartuKeluargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_kependudukan') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nomor_kk')) {
            $raw = trim((string) $this->input('nomor_kk'));
            $cleaned = ltrim($raw, "'");
            $this->merge(['nomor_kk' => $cleaned]);
        }

        if (! $this->filled('status_kesejahteraan')) {
            $kkParam = $this->route('kartuKeluarga');
            $existingVal = $kkParam instanceof KartuKeluarga
                ? ($kkParam->status_kesejahteraan instanceof StatusKesejahteraan
                    ? $kkParam->status_kesejahteraan->value
                    : (string) $kkParam->status_kesejahteraan)
                : StatusKesejahteraan::NonPrioritas->value;

            $this->merge([
                'status_kesejahteraan' => $existingVal !== '' ? $existingVal : StatusKesejahteraan::NonPrioritas->value,
            ]);
        }

        $housingMerge = [];
        if ($this->has('status_kepemilikan_rumah')) {
            $housingMerge['status_kepemilikan_rumah'] = KartuKeluargaOptions::normalizeStatusKepemilikanRumah(
                $this->input('status_kepemilikan_rumah')
            );
        }
        if ($this->has('kondisi_rumah')) {
            $housingMerge['kondisi_rumah'] = KartuKeluargaOptions::normalizeKondisiRumah(
                $this->input('kondisi_rumah')
            );
        }
        if ($this->has('kamar_mandi')) {
            $housingMerge['kamar_mandi'] = KartuKeluargaOptions::normalizeKamarMandi(
                $this->input('kamar_mandi')
            );
        }
        if ($housingMerge !== []) {
            $this->merge($housingMerge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $kkParam = $this->route('kartuKeluarga');
        $kkId = $kkParam instanceof KartuKeluarga ? $kkParam->id : $kkParam;

        return [
            'nomor_kk' => [
                'required',
                'string',
                'digits:16',
                'regex:/^[0-9]{16}$/',
                Rule::unique('kartu_keluarga', 'nomor_kk')->ignore($kkId),
            ],
            'dusun' => ['required', 'string', 'max:100'],
            'rt' => ['required', 'string', 'max:5'],
            'rw' => ['required', 'string', 'max:5'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'status_kesejahteraan' => ['required', Rule::enum(StatusKesejahteraan::class)],
            'status_kepemilikan_rumah' => ['nullable', 'string', 'max:50'],
            'kondisi_rumah' => ['nullable', 'string', 'max:50'],
            'jenis_listrik' => ['nullable', 'string', 'max:50'],
            'kamar_mandi' => ['nullable', 'string', 'max:30'],
            'penghasilan_bulanan' => ['nullable', 'string', 'max:100'],
            'kepemilikan_usaha' => ['nullable', 'string', 'max:150'],
            'kepemilikan_hewan_ternak' => ['nullable', 'string', 'max:150'],
            'kepemilikan_kendaraan_elektronik' => ['nullable', 'string', 'max:200'],
            'kepemilikan_shml' => ['nullable', 'string', 'max:50'],
            'kepemilikan_tanah_bidang' => ['nullable', 'string', 'max:50'],
            'kepemilikan_tanah_sawah' => ['nullable', 'string', 'max:50'],
            'tanaman' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_kk.required' => 'Nomor Kartu Keluarga (KK) wajib diisi.',
            'nomor_kk.digits' => 'Nomor Kartu Keluarga (KK) harus terdiri dari tepat 16 digit angka.',
            'nomor_kk.regex' => 'Nomor Kartu Keluarga (KK) hanya boleh berisi 16 digit angka.',
            'nomor_kk.unique' => 'Nomor Kartu Keluarga (KK) sudah terdaftar.',
            'dusun.required' => 'Nama Dusun wajib diisi.',
            'rt.required' => 'Nomor RT wajib diisi.',
            'rw.required' => 'Nomor RW wajib diisi.',
            'status_kesejahteraan.required' => 'Status kesejahteraan (DTSEN) wajib dipilih.',
        ];
    }
}
