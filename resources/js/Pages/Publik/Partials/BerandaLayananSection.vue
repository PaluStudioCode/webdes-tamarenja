<script setup>
import { Link } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';
</script>

<template>
    <!-- Seksi 6: Layanan Mandiri Warga & Cek Bansos Desa -->
    <section
        id="layanan-mandiri"
        data-testid="beranda-layanan-mandiri-section"
        class="scroll-mt-24 space-y-8 border-t border-slate-200 pt-12 scroll-reveal"
    >
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Layanan Publik
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Layanan Mandiri Warga
            </h2>
        </div>

        <!-- 2 Kartu Layanan Unggulan -->
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <!-- Kartu 1: Pengajuan Surat Online -->
            <div
                data-testid="card-layanan-surat"
                class="flex flex-col justify-between rounded-lg border border-slate-200 bg-white p-6 transition-all hover:border-blue-300 hover:shadow-sm"
            >
                <div class="space-y-4">
                    <div class="space-y-2">
                        <h3 class="text-lg font-semibold text-slate-900">
                            Pengajuan Surat Online
                        </h3>
                        <p class="text-sm leading-relaxed text-slate-600">
                            Ajukan permohonan Surat Keterangan Usaha (SKU), Domisili, SKTM, Pengantar SKCK, dan surat resmi lainnya secara mandiri hanya dengan NIK dan tanggal lahir.
                        </p>
                    </div>

                    <!-- Poin Keunggulan -->
                    <ul class="space-y-2.5 border-t border-slate-100 pt-4 text-sm text-slate-600">
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <span>Verifikasi instan identitas kependudukan terpadu</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <span>Dilengkapi QR Code verifikasi legalitas dokumen resmi</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <span>Notifikasi dan koordinasi cepat petugas via WhatsApp</span>
                        </li>
                    </ul>
                </div>

                <div class="pt-6">
                    <Link
                        href="/layanan-mandiri?tab=pengajuan_surat"
                        class="inline-flex h-11 min-h-[44px] w-full items-center justify-center rounded-md bg-blue-700 px-5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-1"
                    >
                        Ajukan Surat Sekarang
                    </Link>
                </div>
            </div>

            <!-- Kartu 2: Cek Bansos Mandiri -->
            <div
                data-testid="card-layanan-bansos"
                class="flex flex-col justify-between rounded-lg border border-slate-200 bg-white p-6 transition-all hover:border-blue-300 hover:shadow-sm"
            >
                <div class="space-y-4">
                    <div class="space-y-2">
                        <h3 class="text-lg font-semibold text-slate-900">
                            Cek Bantuan Sosial Desa
                        </h3>
                        <p class="text-sm leading-relaxed text-slate-600">
                            Periksa status kepesertaan keluarga Anda pada program BLT Dana Desa, PKH, BPNT, dan bantuan sosial pemerintah secara transparan dan akurat.
                        </p>
                    </div>

                    <!-- Poin Keunggulan -->
                    <ul class="space-y-2.5 border-t border-slate-100 pt-4 text-sm text-slate-600">
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                            <span>Pencocokan data riil kependudukan desa terverifikasi</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                            <span>Penyamaran NIK &amp; nama warga sesuai UU PDP No. 27/2022</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                            <span>Akses publik terbuka tanpa pungutan biaya</span>
                        </li>
                    </ul>
                </div>

                <div class="pt-6">
                    <Link
                        href="/layanan-mandiri?tab=cek_bansos"
                        class="inline-flex h-11 min-h-[44px] w-full items-center justify-center rounded-md bg-emerald-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-1"
                    >
                        Cek Status Bansos
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
