<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\TahunAnggaran;
use App\Services\TahunAnggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class FilterTahunController extends Controller
{
    public function __construct(
        private readonly TahunAnggaranService $tahunAnggaranService,
    ) {}

    /**
     * Perbarui filter Tahun Anggaran khusus sesi pengguna yang sedang login
     * tanpa mengubah profil_desa.tahun_anggaran_aktif publik.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $tahunRules = ['required', 'integer', 'between:2000,2100'];

        if (Schema::hasTable('tahun_anggaran') && TahunAnggaran::query()->exists()) {
            $tahunRules[] = Rule::exists('tahun_anggaran', 'tahun');
        }

        $validated = $request->validate([
            'tahun' => $tahunRules,
        ], [
            'tahun.required' => 'Tahun anggaran wajib dipilih.',
            'tahun.integer' => 'Tahun anggaran harus berupa angka bulat.',
            'tahun.between' => 'Tahun anggaran harus berada di antara 2000 hingga 2100.',
            'tahun.exists' => 'Tahun anggaran belum terdaftar pada Pengaturan Tahun Anggaran.',
        ]);

        $tahun = (int) $validated['tahun'];
        $request->session()->put('filter_tahun', $tahun);
        $detail = $this->tahunAnggaranService->resolveDetailForYear($tahun);

        return back()->with('notification', [
            'type' => 'info',
            'message' => "Filter tampilan diubah ke TA {$tahun} ({$detail['periode_label']}).",
        ]);
    }
}
