<?php

namespace App\Http\Requests\Kependudukan;

use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Models\Penduduk;
use App\Services\KependudukanService;
use App\Support\PendudukOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePendudukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_kependudukan') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nik')) {
            $raw = trim((string) $this->input('nik'));
            $cleaned = ltrim($raw, "'");
            $this->merge(['nik' => $cleaned]);
        }

        $penduduk = $this->route('penduduk');
        if ($penduduk instanceof Penduduk) {
            if (! $this->filled('kartu_keluarga_id')) {
                $this->merge(['kartu_keluarga_id' => $penduduk->kartu_keluarga_id]);
            }
            if (! $this->filled('status_kependudukan')) {
                $statusVal = $penduduk->status_kependudukan instanceof StatusKependudukan
                    ? $penduduk->status_kependudukan->value
                    : (string) $penduduk->status_kependudukan;
                $this->merge(['status_kependudukan' => $statusVal]);
            }
        }

        $normalizedKelas = $this->has('kelas_sekolah')
            ? PendudukOptions::normalizeKelasSekolah($this->input('kelas_sekolah'))
            : ($penduduk instanceof Penduduk ? $penduduk->kelas_sekolah : null);

        $mergeFields = [];
        if ($this->has('agama')) {
            $mergeFields['agama'] = PendudukOptions::normalizeAgama($this->input('agama')) ?? '';
        }
        if ($this->has('kelas_sekolah')) {
            $mergeFields['kelas_sekolah'] = $normalizedKelas;
        }
        if ($this->has('pendidikan')) {
            $mergeFields['pendidikan'] = PendudukOptions::normalizePendidikan(
                $this->input('pendidikan'),
                $normalizedKelas,
                $this->input('tanggal_lahir')
            );
        }
        if ($this->has('pekerjaan')) {
            $mergeFields['pekerjaan'] = PendudukOptions::normalizePekerjaan($this->input('pekerjaan'));
        }
        if ($this->has('suku')) {
            $mergeFields['suku'] = PendudukOptions::normalizeSuku($this->input('suku'));
        }
        if ($this->has('jenis_bpjs')) {
            $mergeFields['jenis_bpjs'] = PendudukOptions::normalizeJenisBpjs($this->input('jenis_bpjs'));
        }
        if ($this->has('peserta_kip_pip')) {
            $mergeFields['peserta_kip_pip'] = PendudukOptions::normalizePesertaKipPip($this->input('peserta_kip_pip'));
        }

        if ($mergeFields !== []) {
            $this->merge($mergeFields);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pendudukParam = $this->route('penduduk');
        $pendudukId = $pendudukParam instanceof Penduduk ? $pendudukParam->id : $pendudukParam;

        return [
            'kartu_keluarga_id' => [
                'required',
                'integer',
                Rule::exists('kartu_keluarga', 'id')->whereNull('deleted_at'),
            ],
            'nik' => [
                'required',
                'string',
                'digits:16',
                'regex:/^[0-9]{16}$/',
                Rule::unique('penduduk', 'nik')->ignore($pendudukId),
            ],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'string', Rule::in(['L', 'P'])],
            'agama' => ['required', 'string', Rule::in(PendudukOptions::AGAMA)],
            'suku' => ['nullable', 'string', 'max:50'],
            'kewarganegaraan' => ['nullable', 'string', Rule::in(['WNI', 'WNA'])],
            'pendidikan' => ['nullable', 'string', Rule::in(PendudukOptions::PENDIDIKAN)],
            'peserta_kip_pip' => ['nullable', 'string', 'max:50'],
            'kelas_sekolah' => ['nullable', 'string', Rule::in(PendudukOptions::KELAS_SEKOLAH)],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'status_perkawinan' => [
                'required',
                'string',
                Rule::in(['belum_kawin', 'kawin', 'cerai_hidup', 'cerai_mati']),
            ],
            'hubungan_keluarga' => [
                'required',
                'string',
                Rule::in([
                    'kepala_keluarga',
                    'istri',
                    'anak',
                    'cucu',
                    'orang_tua',
                    'kakek',
                    'nenek',
                    'famili_lain',
                    'lainnya',
                ]),
            ],
            'status_kesejahteraan' => ['nullable', Rule::enum(StatusKesejahteraan::class)],
            'jenis_bpjs' => ['nullable', 'string', Rule::in(PendudukOptions::JENIS_BPJS)],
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
            'kartu_keluarga_id.required' => 'Kartu Keluarga wajib dipilih.',
            'kartu_keluarga_id.exists' => 'Kartu Keluarga tidak valid atau sudah dihapus.',
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.regex' => 'NIK hanya boleh berisi 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar pada data penduduk lain.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L (Laki-laki) atau P (Perempuan).',
            'agama.required' => 'Agama wajib dipilih.',
            'agama.in' => 'Pilihan agama tidak valid.',
            'pendidikan.in' => 'Pilihan pendidikan terakhir tidak valid.',
            'kelas_sekolah.in' => 'Pilihan kelas sekolah tidak valid.',
            'jenis_bpjs.in' => 'Pilihan kepesertaan BPJS tidak valid.',
            'status_perkawinan.required' => 'Status perkawinan wajib dipilih.',
            'hubungan_keluarga.required' => 'Hubungan dalam keluarga wajib dipilih.',
            'status_kesejahteraan.required' => 'Status kesejahteraan (DTSEN) wajib dipilih.',
            'status_kependudukan.required' => 'Status kependudukan wajib dipilih.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    $validator->errors()->has('kartu_keluarga_id') ||
                    $validator->errors()->has('hubungan_keluarga') ||
                    $validator->errors()->has('status_kependudukan')
                ) {
                    return;
                }

                $status = (string) $this->input('status_kependudukan', StatusKependudukan::Aktif->value);
                $hubungan = (string) $this->input('hubungan_keluarga');
                $kkId = (int) $this->input('kartu_keluarga_id');

                if (
                    $kkId <= 0 ||
                    $status !== StatusKependudukan::Aktif->value ||
                    ! array_key_exists($hubungan, KependudukanService::UNIQUE_ACTIVE_HUBUNGAN)
                ) {
                    return;
                }

                $pendudukParam = $this->route('penduduk');
                $pendudukId = $pendudukParam instanceof Penduduk
                    ? $pendudukParam->id
                    : ($pendudukParam ? (int) $pendudukParam : null);

                $conflict = app(KependudukanService::class)->findConflictingActiveRoleHolder(
                    $kkId,
                    $hubungan,
                    $pendudukId
                );

                if ($conflict !== null) {
                    $label = KependudukanService::UNIQUE_ACTIVE_HUBUNGAN[$hubungan];
                    $validator->errors()->add(
                        'hubungan_keluarga',
                        "Dalam 1 Kartu Keluarga tidak boleh terdapat lebih dari 1 {$label} aktif. Saat ini {$label} aktif pada KK ini adalah {$conflict->nama_lengkap} (NIK: {$conflict->nik})."
                    );
                }
            },
        ];
    }
}
