<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

class UploadBuktiTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_pengirim' => ['required', 'string', 'max:150'],
            'bank_pengirim' => ['nullable', 'string', 'max:100'],
            'tanggal_transfer' => ['required', 'date', 'before_or_equal:today'],
            'nominal_transfer' => ['nullable', 'integer', 'min:1000'],
            'catatan_desa' => ['nullable', 'string', 'max:500'],
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_pengirim.required' => 'Nama pengirim atau perwakilan Kantor Desa wajib diisi.',
            'tanggal_transfer.required' => 'Tanggal transfer wajib diisi.',
            'tanggal_transfer.before_or_equal' => 'Tanggal transfer tidak boleh melebihi tanggal hari ini.',
            'nominal_transfer.required' => 'Nominal yang ditransfer wajib diisi.',
            'nominal_transfer.min' => 'Nominal transfer tidak valid.',
            'bukti_transfer.required' => 'Berkas bukti transfer wajib diunggah.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'bukti_transfer.max' => 'Ukuran file bukti transfer maksimal 5 MB.',
        ];
    }
}
