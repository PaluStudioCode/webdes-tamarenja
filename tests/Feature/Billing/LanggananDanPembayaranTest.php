<?php

namespace Tests\Feature\Billing;

use App\Enums\StatusTagihanLangganan;
use App\Models\LanggananWebsite;
use App\Models\TagihanLangganan;
use App\Models\User;
use Database\Seeders\BillingPembayaranLunasSeeder;
use Database\Seeders\BillingSeeder;
use Database\Seeders\EssentialDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LanggananDanPembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('private');
        config()->set('billing.enforced', true);

        $this->seed([EssentialDesaSeeder::class, BillingSeeder::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_website_is_locked_across_public_and_panel_routes_when_unpaid_while_whitelisted_routes_stay_open(): void
    {
        // Seluruh halaman publik langsung redirect ke /tagihan saat belum lunas
        foreach (['/', '/kegiatan', '/unduhan', '/layanan-mandiri'] as $publicRoute) {
            $this->get($publicRoute)
                ->assertRedirect('/tagihan');
        }

        // Halaman /tagihan tetap terbuka beserta rincian tepat Rp 2.500.000/tahun & BNI 1340480774
        $this->get('/tagihan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Billing/Tagihan')
                ->where('summary.is_active', false)
                ->where('subscription.nominal_tahunan', 2500000)
                ->where('subscription.nama_bank', 'BNI')
                ->where('subscription.nomor_rekening', '1340480774')
                ->where('subscription.atas_nama_rekening', 'DAMSIK')
                ->where('active_invoice.nominal', 2500000)
                ->where('active_invoice.rincian_biaya.0.label', 'Domain .com (1 Tahun)')
                ->where('active_invoice.rincian_biaya.0.nominal', 235000)
                ->where('active_invoice.rincian_biaya.1.nominal', 665901)
                ->where('active_invoice.rincian_biaya.2.nominal', 99099)
                ->where('active_invoice.rincian_biaya.3.nominal', 1500000)
                ->where('active_invoice.invoice_download_url', null)
            );

        // Unduh invoice PDF belum tersedia (403) sebelum tagihan berstatus lunas
        $invoice = TagihanLangganan::query()->firstOrFail();
        $this->get("/tagihan/{$invoice->id}/invoice")->assertForbidden();

        // Halaman login tetap terbuka
        $this->get('/login')->assertOk();

        // Perangkat desa yang login atau mengakses /panel/* otomatis diarahkan ke /tagihan
        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        $this->actingAs($sekdes)
            ->get('/panel/dashboard')
            ->assertRedirect('/tagihan');

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => 'sekdes@desa.id',
            'password' => 'password',
        ])->assertRedirect('/tagihan');
    }

    public function test_desa_uploads_proof_owner_rejects_desa_reuploads_and_owner_approves_to_unlock_website(): void
    {
        $owner = User::query()->where('is_billing_owner', true)->firstOrFail();
        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $invoice = TagihanLangganan::query()->firstOrFail();

        // 1. Kantor Desa unggah bukti transfer manual di /tagihan hanya dengan 4 input (Nama, Bank, Tgl, Bukti)
        $firstProof = UploadedFile::fake()->image('struk-bni.png', 800, 1000);

        $this->from('/tagihan')
            ->post("/tagihan/{$invoice->id}/bukti-transfer", [
                'nama_pengirim' => 'Efendi (Kaur Keuangan Desa)',
                'bank_pengirim' => 'BNI',
                'tanggal_transfer' => now()->format('Y-m-d'),
                'bukti_transfer' => $firstProof,
            ])
            ->assertRedirect('/tagihan')
            ->assertSessionHas('notification.type', 'success');

        $invoice->refresh();
        $this->assertSame(StatusTagihanLangganan::MenungguKonfirmasi, $invoice->status);
        $this->assertSame(2500000, $invoice->nominal_transfer);
        $this->assertNotNull($invoice->bukti_transfer_path);
        Storage::disk('private')->assertExists($invoice->bukti_transfer_path);
        Storage::disk('public')->assertMissing($invoice->bukti_transfer_path);

        // Tidak boleh upload ulang saat status masih menunggu konfirmasi
        $this->from('/tagihan')
            ->post("/tagihan/{$invoice->id}/bukti-transfer", [
                'nama_pengirim' => 'Spam Upload',
                'tanggal_transfer' => now()->format('Y-m-d'),
                'nominal_transfer' => 2500000,
                'bukti_transfer' => UploadedFile::fake()->create('spam.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('bukti_transfer');

        // Sebelum dikonfirmasi, website tetap diarahkan ke /tagihan untuk publik
        $this->get('/')->assertRedirect('/tagihan');

        // 2. 1 Akun pengelola login via /login -> langsung diarahkan ke /billing
        $this->post('/login', [
            'email' => $owner->email,
            'password' => config('billing.owner_password', 'password'),
        ])->assertRedirect('/billing');

        $this->actingAs($owner)
            ->get('/billing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Billing/AdminIndex')
                ->where('stats.menunggu_konfirmasi', 1)
                ->has('invoices', 1)
            );

        // Akun pengelola dapat melihat stream bukti transfer privat
        $this->actingAs($owner)
            ->get("/billing/tagihan/{$invoice->id}/bukti")
            ->assertOk();

        // 3. Pengelola menolak bukti transfer dengan alasan
        $firstStoredPath = $invoice->bukti_transfer_path;

        $this->actingAs($owner)
            ->from('/billing')
            ->post("/billing/tagihan/{$invoice->id}/tolak", [
                'alasan_penolakan' => 'Foto struk terpotong, nomor referensi tidak terbaca.',
            ])
            ->assertRedirect('/billing');

        $invoice->refresh();
        $this->assertSame(StatusTagihanLangganan::Ditolak, $invoice->status);
        $this->assertSame('Foto struk terpotong, nomor referensi tidak terbaca.', $invoice->alasan_penolakan);

        // Website tetap diarahkan ke /tagihan setelah penolakan
        $this->post('/logout');
        $this->get('/')->assertRedirect('/tagihan');

        // 4. Kantor Desa mengunggah ulang bukti baru (PDF) -> berkas lama terhapus
        $secondProof = UploadedFile::fake()->create('bukti-transfer-bni-jelas.pdf', 200, 'application/pdf');

        $this->from('/tagihan')
            ->post("/tagihan/{$invoice->id}/bukti-transfer", [
                'nama_pengirim' => 'Efendi (Kaur Keuangan Desa)',
                'bank_pengirim' => 'BNI',
                'tanggal_transfer' => now()->format('Y-m-d'),
                'nominal_transfer' => 2500000,
                'bukti_transfer' => $secondProof,
            ])
            ->assertRedirect('/tagihan')
            ->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame(StatusTagihanLangganan::MenungguKonfirmasi, $invoice->status);
        $this->assertNull($invoice->alasan_penolakan);
        Storage::disk('private')->assertMissing($firstStoredPath);
        Storage::disk('private')->assertExists($invoice->bukti_transfer_path);

        // 5. Pengelola mengonfirmasi pembayaran LUNAS -> website langsung aktif 1 tahun!
        $this->actingAs($owner)
            ->from('/billing')
            ->post("/billing/tagihan/{$invoice->id}/konfirmasi", [
                'catatan_pengelola' => 'Dana Rp 2.500.000 sudah masuk rekening BNI.',
            ])
            ->assertRedirect('/billing')
            ->assertSessionHas('notification.type', 'success');

        $invoice->refresh();
        $subscription = LanggananWebsite::singleton();

        $this->assertSame(StatusTagihanLangganan::Lunas, $invoice->status);
        $this->assertSame($owner->id, $invoice->dikonfirmasi_oleh);
        $this->assertNotNull($subscription->berlaku_sampai);
        $this->assertSame($invoice->periode_selesai->format('Y-m-d'), $subscription->berlaku_sampai->format('Y-m-d'));

        // Sekarang Portal Publik & Panel Operasional Desa langsung terbuka normal!
        $this->post('/logout');

        // Setelah lunas, halaman /tagihan menyediakan URL download invoice dan PDF dapat diunduh
        $this->get('/tagihan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Billing/Tagihan')
                ->where('active_invoice.status', 'lunas')
                ->where('active_invoice.invoice_download_url', "/tagihan/{$invoice->id}/invoice")
            );

        $pdfResponse = $this->get("/tagihan/{$invoice->id}/invoice");
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringContainsString("Invoice-{$invoice->nomor_invoice}.pdf", (string) $pdfResponse->headers->get('content-disposition'));

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Publik/Beranda'));

        $this->actingAs($sekdes)
            ->get('/panel/dashboard')
            ->assertOk();
    }

    public function test_website_automatically_relocks_after_annual_subscription_expires(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 1, 9, 0, 0));

        $owner = User::query()->where('is_billing_owner', true)->firstOrFail();
        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        $invoice = TagihanLangganan::query()->firstOrFail();
        $invoice->update([
            'periode_mulai' => '2026-06-01',
            'periode_selesai' => '2027-05-31',
        ]);

        // Konfirmasi lunas untuk periode 1 tahun (1 Jun 2026 - 31 Mei 2027)
        $this->actingAs($owner)->post("/billing/tagihan/{$invoice->id}/konfirmasi");
        $this->post('/logout');

        // Pada hari terakhir masa aktif (31 Mei 2027) -> masih aktif
        Carbon::setTestNow(Carbon::create(2027, 5, 31, 23, 0, 0));
        $this->get('/')->assertOk();
        $this->actingAs($sekdes)->get('/panel/dashboard')->assertOk();

        // Lewat 1 hari (1 Juni 2027) -> otomatis redirect kembali ke /tagihan
        $this->post('/logout');
        Carbon::setTestNow(Carbon::create(2027, 6, 1, 0, 5, 0));

        $this->get('/')->assertRedirect('/tagihan');

        $this->get('/tagihan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Billing/Tagihan')
                ->where('summary.status_code', 'kedaluwarsa')
            );

        $this->actingAs($sekdes)
            ->get('/panel/dashboard')
            ->assertRedirect('/tagihan');
    }

    public function test_billing_owner_is_isolated_from_village_admin_and_village_users_cannot_access_billing_admin(): void
    {
        $owner = User::query()->where('is_billing_owner', true)->firstOrFail();
        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $kades = User::query()->where('email', 'kades@desa.id')->firstOrFail();
        $invoice = TagihanLangganan::query()->firstOrFail();

        // Aktifkan langganan terlebih dahulu agar sekdes bisa mengakses /panel/pengaturan/pengguna
        $this->actingAs($owner)->post("/billing/tagihan/{$invoice->id}/konfirmasi");

        // Seluruh peran desa ditolak (403) pada endpoint /billing/*
        foreach ([$sekdes, $kades] as $villageUser) {
            $this->actingAs($villageUser)->get('/billing')->assertForbidden();
            $this->actingAs($villageUser)->post('/billing/tagihan', [])->assertForbidden();
            $this->actingAs($villageUser)->post("/billing/tagihan/{$invoice->id}/konfirmasi")->assertForbidden();
            $this->actingAs($villageUser)->post("/billing/tagihan/{$invoice->id}/tolak", ['alasan_penolakan' => 'tes penolakan'])->assertForbidden();
            $this->actingAs($villageUser)->get("/billing/tagihan/{$invoice->id}/bukti")->assertForbidden();
            $this->actingAs($villageUser)->put('/billing/pengaturan', [])->assertForbidden();
        }

        // Akun pengelola tidak muncul di daftar pengguna desa milik sekdes
        $this->actingAs($sekdes)
            ->get('/panel/pengaturan/pengguna')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pengaturan/Pengguna')
                ->has('users.data', 4)
            );

        // Admin desa tidak bisa mengubah, menonaktifkan, atau menghapus akun pengelola (404 anti-IDOR)
        $this->actingAs($sekdes)
            ->put("/panel/pengaturan/pengguna/{$owner->id}", [
                'name' => 'Coba Ubah',
                'email' => $owner->email,
                'role' => 'sekdes',
                'is_active' => false,
            ])
            ->assertNotFound();

        $this->actingAs($sekdes)
            ->patch("/panel/pengaturan/pengguna/{$owner->id}/toggle-status")
            ->assertNotFound();

        $this->actingAs($sekdes)
            ->delete("/panel/pengaturan/pengguna/{$owner->id}")
            ->assertNotFound();

        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($owner->fresh()->is_billing_owner);

        // Akun pengelola yang mengakses /panel/* diarahkan ke /billing, namun tetap bisa pratinjau /
        $this->actingAs($owner)->get('/panel/dashboard')->assertRedirect('/billing');
        $this->actingAs($owner)->get('/')->assertOk();
    }

    public function test_billing_owner_can_manage_invoices_settings_manual_suspension_and_setup_command(): void
    {
        $owner = User::query()->where('is_billing_owner', true)->firstOrFail();

        // Buat tagihan tahunan baru periode berikutnya
        $this->actingAs($owner)
            ->from('/billing')
            ->post('/billing/tagihan', [
                'tahun_periode' => 2027,
                'judul_tagihan' => 'Perpanjangan Website Desa Tamarenja 2027/2028',
                'periode_mulai' => '2027-01-01',
                'periode_selesai' => '2027-12-31',
                'tanggal_jatuh_tempo' => '2027-01-15',
                'nominal' => 2500000,
                'rincian_biaya' => [
                    ['label' => 'Domain .com (1 Tahun)', 'nominal' => 235000, 'keterangan' => 'Perpanjangan domain'],
                    ['label' => 'Server, Maintenance & PPN 11%', 'nominal' => 2265000, 'keterangan' => 'Paket tahunan'],
                ],
            ])
            ->assertRedirect('/billing')
            ->assertSessionHasNoErrors();

        $newInvoice = TagihanLangganan::query()->where('tahun_periode', 2027)->firstOrFail();
        $this->assertStringStartsWith('INV-TMR-2027-', $newInvoice->nomor_invoice);

        // Perbarui pengaturan rekening & tarif tahunan (tanpa kontrol manual masa aktif / penangguhan)
        $this->actingAs($owner)
            ->from('/billing')
            ->put('/billing/pengaturan', [
                'nama_paket' => 'Langganan Website Resmi Desa Tahunan',
                'nominal_tahunan' => 2500000,
                'nama_bank' => 'BNI',
                'nomor_rekening' => '1340480774',
                'atas_nama_rekening' => 'DAMSIK',
                'nama_pengelola' => 'Damsik',
                'no_wa_pengelola' => '6281234567890',
                'catatan_pembayaran' => 'Cantumkan kode invoice pada berita transfer.',
            ])
            ->assertRedirect('/billing')
            ->assertSessionHasNoErrors();

        $subAfter = LanggananWebsite::singleton();
        $this->assertSame('6281234567890', $subAfter->no_wa_pengelola);
        $this->assertNull($subAfter->berlaku_sampai);
        $this->assertFalse($subAfter->is_ditangguhkan);

        // Hapus tagihan yang belum lunas
        $this->actingAs($owner)
            ->from('/billing')
            ->delete("/billing/tagihan/{$newInvoice->id}")
            ->assertRedirect('/billing');

        $this->assertDatabaseMissing('tagihan_langganan', ['id' => $newInvoice->id]);

        // Uji perintah CLI php artisan billing:setup menjaga tepat 1 akun pengelola
        $this->artisan('billing:setup', [
            '--email' => 'damsik.billing@tamarenja.desa.id',
            '--password' => 'SandiAman2026!',
            '--name' => 'Damsik (Pengelola)',
            '--nominal' => 2500000,
        ])->assertSuccessful();

        $this->assertSame(1, User::query()->where('is_billing_owner', true)->count());
        $updatedOwner = User::query()->where('is_billing_owner', true)->firstOrFail();
        $this->assertSame('damsik.billing@tamarenja.desa.id', $updatedOwner->email);
        $this->assertTrue(Hash::check('SandiAman2026!', $updatedOwner->password));
    }

    public function test_dedicated_billing_login_page_never_redirects_to_tagihan_and_authenticates_only_billing_owner(): void
    {
        $owner = User::query()->where('is_billing_owner', true)->firstOrFail();

        // Saat website terkunci, /billing/login tetap terbuka 200 OK (tidak redirect ke /tagihan)
        $this->get('/billing/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Billing/Login'));

        // Guest yang membuka /billing langsung diarahkan ke /billing/login
        $this->get('/billing')->assertRedirect('/billing/login');

        // Perangkat desa ditolak saat mencoba login di /billing/login dan tetap di /billing/login
        $this->from('/billing/login')
            ->post('/billing/login', [
                'email' => 'sekdes@desa.id',
                'password' => 'password',
            ])
            ->assertRedirect('/billing/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 1 Akun pengelola berhasil login di /billing/login -> langsung ke /billing
        $this->from('/billing/login')
            ->post('/billing/login', [
                'email' => $owner->email,
                'password' => config('billing.owner_password', 'password'),
            ])
            ->assertRedirect('/billing');
        $this->assertAuthenticatedAs($owner);

        // Jika sudah login sebagai pengelola dan membuka /billing/login -> langsung ke /billing
        $this->get('/billing/login')->assertRedirect('/billing');

        // Logout dari akun pengelola kembali ke /billing/login (bukan /tagihan)
        $this->post('/logout')->assertRedirect('/billing/login');
        $this->assertGuest();
    }

    public function test_paid_seeder_marks_26_november_2026_payment_as_lunas_with_generated_proof_image(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 11, 0, 0));

        // Jalankan 2 kali untuk memastikan idempoten di production
        $this->seed(BillingPembayaranLunasSeeder::class);
        $this->seed(BillingPembayaranLunasSeeder::class);

        $this->assertSame(1, TagihanLangganan::query()->where('nomor_invoice', 'INV-TMR-2026-001')->count());

        $invoice = TagihanLangganan::query()->where('nomor_invoice', 'INV-TMR-2026-001')->firstOrFail();
        $subscription = LanggananWebsite::singleton();
        $owner = User::query()->where('is_billing_owner', true)->firstOrFail();

        $this->assertSame(StatusTagihanLangganan::Lunas, $invoice->status);
        $this->assertSame('2026-11-26', $invoice->periode_mulai?->format('Y-m-d'));
        $this->assertSame('2027-11-25', $invoice->periode_selesai?->format('Y-m-d'));
        $this->assertSame('2026-11-26', $invoice->tanggal_transfer?->format('Y-m-d'));
        $this->assertSame('2026-11-26', $invoice->dikonfirmasi_pada?->format('Y-m-d'));
        $this->assertSame(2500000, (int) $invoice->nominal);
        $this->assertSame('image/png', $invoice->bukti_transfer_mime);
        Storage::disk('private')->assertExists((string) $invoice->bukti_transfer_path);

        $this->assertSame('2026-11-26', $subscription->berlaku_mulai?->format('Y-m-d'));
        $this->assertSame('2027-11-25', $subscription->berlaku_sampai?->format('Y-m-d'));
        $this->assertFalse($subscription->is_ditangguhkan);

        // Website langsung aktif (200 OK) dan invoice lunas PDF dapat diunduh
        $this->get('/')->assertOk();
        $this->get("/tagihan/{$invoice->id}/invoice")->assertOk();

        // Akun pengelola dapat melihat stream gambar bukti transfer PNG
        $proofResp = $this->actingAs($owner)->get("/billing/tagihan/{$invoice->id}/bukti");
        $proofResp->assertOk();
        $this->assertStringContainsString('image/png', (string) $proofResp->headers->get('content-type'));
    }
}
