<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveTahunAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-village-settings');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('tahunAnggaran') !== null;

        $rules = [
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];

        if (! $isUpdate) {
            $rules['tahun'] = [
                'required',
                'integer',
                'between:2000,2100',
                Rule::unique('tahun_anggaran', 'tahun'),
            ];
            $rules['is_aktif'] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun anggaran wajib diisi.',
            'tahun.integer' => 'Tahun anggaran harus berupa angka bulat 4 digit.',
            'tahun.between' => 'Tahun anggaran harus berada di antara 2000 hingga 2100.',
            'tahun.unique' => 'Tahun anggaran tersebut sudah terdaftar.',
            'tanggal_mulai.required' => 'Tanggal mulai periode tahun anggaran wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai periode tahun anggaran wajib diisi.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after' => 'Tanggal selesai harus lebih besar dari tanggal mulai.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
