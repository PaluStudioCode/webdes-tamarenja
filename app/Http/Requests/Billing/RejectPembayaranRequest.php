<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

class RejectPembayaranRequest extends FormRequest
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
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan_penolakan.required' => 'Alasan penolakan bukti transfer wajib diisi agar pihak desa mengetahui perbaikannya.',
            'alasan_penolakan.min' => 'Tuliskan alasan penolakan minimal 5 karakter.',
        ];
    }
}
