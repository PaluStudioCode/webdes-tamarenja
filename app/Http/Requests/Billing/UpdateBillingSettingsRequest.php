<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBillingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isBillingOwner();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_paket' => ['required', 'string', 'max:150'],
            'nominal_tahunan' => ['required', 'integer', 'min:10000'],
            'nama_bank' => ['required', 'string', 'max:80'],
            'nomor_rekening' => ['required', 'string', 'max:80'],
            'atas_nama_rekening' => ['required', 'string', 'max:150'],
            'nama_pengelola' => ['nullable', 'string', 'max:150'],
            'no_wa_pengelola' => ['nullable', 'string', 'max:30'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:1000'],
            'rincian_biaya_default' => ['nullable', 'array', 'max:12'],
            'rincian_biaya_default.*.label' => ['required_with:rincian_biaya_default', 'string', 'max:150'],
            'rincian_biaya_default.*.nominal' => ['nullable', 'integer', 'min:0'],
            'rincian_biaya_default.*.keterangan' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_paket.required' => 'Nama paket langganan wajib diisi.',
            'nominal_tahunan.required' => 'Nominal tarif tahunan wajib diisi.',
            'nama_bank.required' => 'Nama bank tujuan transfer wajib diisi.',
            'nomor_rekening.required' => 'Nomor rekening tujuan transfer wajib diisi.',
            'atas_nama_rekening.required' => 'Nama pemilik rekening wajib diisi.',
        ];
    }
}
