<?php

namespace App\Http\Requests\Kependudukan;

use App\Enums\StatusKependudukan;
use App\Models\Penduduk;
use App\Services\KependudukanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MutasiPendudukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_kependudukan') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_kependudukan' => ['required', Rule::enum(StatusKependudukan::class)],
            'tanggal_mutasi' => ['nullable', 'date', 'before_or_equal:today'],
            'catatan_mutasi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_kependudukan.required' => 'Status kependudukan baru wajib dipilih.',
            'tanggal_mutasi.date' => 'Format tanggal mutasi tidak valid.',
            'tanggal_mutasi.before_or_equal' => 'Tanggal mutasi tidak boleh melebihi hari ini.',
            'catatan_mutasi.max' => 'Catatan mutasi maksimal 255 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('status_kependudukan')) {
                    return;
                }

                $targetStatus = (string) $this->input('status_kependudukan');
                if ($targetStatus !== StatusKependudukan::Aktif->value) {
                    return;
                }

                $pendudukParam = $this->route('penduduk');
                $penduduk = $pendudukParam instanceof Penduduk
                    ? $pendudukParam
                    : ($pendudukParam ? Penduduk::query()->find((int) $pendudukParam) : null);

                if (! $penduduk) {
                    return;
                }

                $hubungan = (string) $penduduk->hubungan_keluarga;
                if (! array_key_exists($hubungan, KependudukanService::UNIQUE_ACTIVE_HUBUNGAN)) {
                    return;
                }

                $conflict = app(KependudukanService::class)->findConflictingActiveRoleHolder(
                    (int) $penduduk->kartu_keluarga_id,
                    $hubungan,
                    $penduduk->id
                );

                if ($conflict !== null) {
                    $label = KependudukanService::UNIQUE_ACTIVE_HUBUNGAN[$hubungan];
                    $validator->errors()->add(
                        'status_kependudukan',
                        "Tidak dapat mengaktifkan kembali {$penduduk->nama_lengkap} sebagai {$label} karena pada KK ini sudah terdapat {$label} aktif atas nama {$conflict->nama_lengkap} (NIK: {$conflict->nik})."
                    );
                }
            },
        ];
    }
}
