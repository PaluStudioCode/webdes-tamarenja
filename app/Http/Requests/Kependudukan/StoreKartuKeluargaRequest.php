<?php

namespace App\Http\Requests\Kependudukan;

use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Services\KependudukanService;
use App\Support\KartuKeluargaOptions;
use App\Support\PendudukOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreKartuKeluargaRequest extends FormRequest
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
            $this->merge(['status_kesejahteraan' => StatusKesejahteraan::NonPrioritas->value]);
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

        if (is_array($this->input('anggota'))) {
            $cleanedAnggota = array_map(function ($member) {
                if (! is_array($member)) {
                    return $member;
                }
                if (isset($member['nik'])) {
                    $member['nik'] = ltrim(trim((string) $member['nik']), "'");
                }
                if (array_key_exists('agama', $member)) {
                    $member['agama'] = PendudukOptions::normalizeAgama($member['agama']) ?? '';
                }
                $normalizedKelas = array_key_exists('kelas_sekolah', $member)
                    ? PendudukOptions::normalizeKelasSekolah($member['kelas_sekolah'])
                    : null;
                if (array_key_exists('kelas_sekolah', $member)) {
                    $member['kelas_sekolah'] = $normalizedKelas;
                }
                if (array_key_exists('pendidikan', $member)) {
                    $member['pendidikan'] = PendudukOptions::normalizePendidikan(
                        $member['pendidikan'],
                        $normalizedKelas,
                        $member['tanggal_lahir'] ?? null
                    );
                }
                if (array_key_exists('pekerjaan', $member)) {
                    $member['pekerjaan'] = PendudukOptions::normalizePekerjaan($member['pekerjaan']);
                }
                if (array_key_exists('suku', $member)) {
                    $member['suku'] = PendudukOptions::normalizeSuku($member['suku']);
                }
                if (array_key_exists('jenis_bpjs', $member)) {
                    $member['jenis_bpjs'] = PendudukOptions::normalizeJenisBpjs($member['jenis_bpjs']);
                }
                if (array_key_exists('peserta_kip_pip', $member)) {
                    $member['peserta_kip_pip'] = PendudukOptions::normalizePesertaKipPip($member['peserta_kip_pip']);
                }

                return $member;
            }, $this->input('anggota'));

            $this->merge(['anggota' => $cleanedAnggota]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nomor_kk' => [
                'required',
                'string',
                'digits:16',
                'regex:/^[0-9]{16}$/',
                Rule::unique('kartu_keluarga', 'nomor_kk')->whereNull('deleted_at'),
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
            'anggota' => ['nullable', 'array'],
            'anggota.*.nik' => [
                'required',
                'string',
                'digits:16',
                'regex:/^[0-9]{16}$/',
                'distinct',
                Rule::unique('penduduk', 'nik')->whereNull('deleted_at'),
            ],
            'anggota.*.nama_lengkap' => ['required', 'string', 'max:150'],
            'anggota.*.tempat_lahir' => ['required', 'string', 'max:100'],
            'anggota.*.tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'anggota.*.jenis_kelamin' => ['required', 'string', Rule::in(['L', 'P'])],
            'anggota.*.agama' => ['required', 'string', Rule::in(PendudukOptions::AGAMA)],
            'anggota.*.suku' => ['nullable', 'string', 'max:50'],
            'anggota.*.kewarganegaraan' => ['nullable', 'string', Rule::in(['WNI', 'WNA'])],
            'anggota.*.pendidikan' => ['nullable', 'string', Rule::in(PendudukOptions::PENDIDIKAN)],
            'anggota.*.peserta_kip_pip' => ['nullable', 'string', 'max:50'],
            'anggota.*.kelas_sekolah' => ['nullable', 'string', Rule::in(PendudukOptions::KELAS_SEKOLAH)],
            'anggota.*.pekerjaan' => ['nullable', 'string', 'max:100'],
            'anggota.*.jenis_bpjs' => ['nullable', 'string', Rule::in(PendudukOptions::JENIS_BPJS)],
            'anggota.*.status_perkawinan' => [
                'required',
                'string',
                Rule::in(['belum_kawin', 'kawin', 'cerai_hidup', 'cerai_mati']),
            ],
            'anggota.*.hubungan_keluarga' => [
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
            'anggota.*.nik.required' => 'NIK anggota keluarga wajib diisi.',
            'anggota.*.nik.digits' => 'NIK anggota keluarga harus terdiri dari tepat 16 digit angka.',
            'anggota.*.nik.regex' => 'NIK anggota keluarga hanya boleh berisi 16 digit angka.',
            'anggota.*.nik.distinct' => 'Terdapat NIK anggota keluarga yang sama di dalam satu form KK.',
            'anggota.*.nik.unique' => 'NIK anggota keluarga sudah terdaftar pada warga aktif lain.',
            'anggota.*.nama_lengkap.required' => 'Nama lengkap anggota keluarga wajib diisi.',
            'anggota.*.tempat_lahir.required' => 'Tempat lahir anggota keluarga wajib diisi.',
            'anggota.*.tanggal_lahir.required' => 'Tanggal lahir anggota keluarga wajib diisi.',
            'anggota.*.tanggal_lahir.before_or_equal' => 'Tanggal lahir anggota keluarga tidak boleh di masa depan.',
            'anggota.*.jenis_kelamin.required' => 'Jenis kelamin anggota keluarga wajib dipilih.',
            'anggota.*.agama.required' => 'Agama anggota keluarga wajib dipilih.',
            'anggota.*.agama.in' => 'Pilihan agama anggota keluarga tidak valid.',
            'anggota.*.pendidikan.in' => 'Pilihan pendidikan anggota keluarga tidak valid.',
            'anggota.*.kelas_sekolah.in' => 'Pilihan kelas sekolah anggota keluarga tidak valid.',
            'anggota.*.jenis_bpjs.in' => 'Pilihan kepesertaan BPJS anggota keluarga tidak valid.',
            'anggota.*.status_perkawinan.required' => 'Status perkawinan anggota keluarga wajib dipilih.',
            'anggota.*.hubungan_keluarga.required' => 'Hubungan dalam keluarga wajib dipilih.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $anggota = $this->input('anggota');
                if (! is_array($anggota) || count($anggota) === 0) {
                    return;
                }

                $seenActiveRoles = [];

                foreach ($anggota as $idx => $member) {
                    if (! is_array($member)) {
                        continue;
                    }

                    $hubungan = (string) ($member['hubungan_keluarga'] ?? '');
                    $status = (string) ($member['status_kependudukan'] ?? StatusKependudukan::Aktif->value);

                    if (
                        $status !== StatusKependudukan::Aktif->value ||
                        ! array_key_exists($hubungan, KependudukanService::UNIQUE_ACTIVE_HUBUNGAN)
                    ) {
                        continue;
                    }

                    if (isset($seenActiveRoles[$hubungan])) {
                        $label = KependudukanService::UNIQUE_ACTIVE_HUBUNGAN[$hubungan];
                        $firstNumber = $seenActiveRoles[$hubungan] + 1;
                        $validator->errors()->add(
                            "anggota.{$idx}.hubungan_keluarga",
                            "Dalam 1 Kartu Keluarga tidak boleh terdapat lebih dari 1 {$label} aktif (sudah ditetapkan pada Anggota #{$firstNumber})."
                        );

                        continue;
                    }

                    $seenActiveRoles[$hubungan] = (int) $idx;
                }
            },
        ];
    }
}
