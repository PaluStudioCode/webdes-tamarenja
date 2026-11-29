<?php

namespace App\Http\Requests\Pengaturan;

use App\Support\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-village-settings');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('display_name'))) {
            $this->merge([
                'display_name' => trim($this->input('display_name')),
            ]);
        }

        if (is_string($this->input('description'))) {
            $this->merge([
                'description' => trim($this->input('description')),
            ]);
        }

        if (is_array($this->input('permissions'))) {
            $this->merge([
                'permissions' => array_values(array_unique(array_filter(
                    array_map(fn ($v) => trim((string) $v), $this->input('permissions')),
                    fn ($v) => $v !== ''
                ))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(PermissionCatalog::allKeys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'display_name.required' => 'Nama peran wajib diisi.',
            'display_name.max' => 'Nama peran maksimal 120 karakter.',
            'description.max' => 'Deskripsi peran maksimal 255 karakter.',
            'permissions.required' => 'Pilih minimal 1 hak akses modul untuk peran ini.',
            'permissions.min' => 'Pilih minimal 1 hak akses modul untuk peran ini.',
            'permissions.*.in' => 'Salah satu hak akses yang dipilih tidak terdaftar pada katalog sistem.',
        ];
    }
}
