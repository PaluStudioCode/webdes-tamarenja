<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

class SaveTagihanLanggananRequest extends FormRequest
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
            'tahun_periode' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul_tagihan' => ['required', 'string', 'max:180'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after:periode_mulai'],
            'tanggal_jatuh_tempo' => ['required', 'date'],
            'nominal' => ['required', 'integer', 'min:10000'],
            'catatan_pengelola' => ['nullable', 'string', 'max:1000'],
            'rincian_biaya' => ['nullable', 'array', 'max:12'],
            'rincian_biaya.*.label' => ['required_with:rincian_biaya', 'string', 'max:150'],
            'rincian_biaya.*.nominal' => ['nullable', 'integer', 'min:0'],
            'rincian_biaya.*.keterangan' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun_periode.required' => 'Tahun periode tagihan wajib diisi.',
            'judul_tagihan.required' => 'Judul tagihan wajib diisi.',
            'periode_mulai.required' => 'Tanggal mulai periode wajib diisi.',
            'periode_selesai.required' => 'Tanggal selesai periode wajib diisi.',
            'periode_selesai.after' => 'Tanggal selesai periode harus setelah tanggal mulai.',
            'tanggal_jatuh_tempo.required' => 'Tanggal jatuh tempo wajib diisi.',
            'nominal.required' => 'Total nominal tagihan wajib diisi.',
            'nominal.min' => 'Nominal tagihan minimal Rp 10.000.',
        ];
    }
}
