<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Eye, EyeOff, ShieldCheck } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import GlobalNotificationHost from '@/Components/GlobalNotificationHost.vue';

const page = usePage();
const namaDesa = computed(() => page.props?.profil_desa?.nama_desa || 'Tamarenja');

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/billing/login', {
        onFinish: () => {
            form.reset('password');
        },
    });
}
</script>

<template>
    <Head :title="`Login Konfirmasi Pembayaran — Desa ${namaDesa}`" />
    <GlobalNotificationHost />

    <div
        data-testid="billing-login-page"
        class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-10 text-slate-900"
    >
        <main class="w-full max-w-sm">
            <div class="rounded-xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-7">
                <div class="text-center">
                    <div
                        class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-slate-900 text-white"
                    >
                        <ShieldCheck class="h-5 w-5" />
                    </div>
                    <h1 class="mt-3.5 text-lg font-bold tracking-tight text-slate-900">
                        Konfirmasi Pembayaran
                    </h1>
                    <p class="mt-1 text-xs text-slate-500">
                        Masuk menggunakan akun pengelola layanan Desa {{ namaDesa }}
                    </p>
                </div>

                <form
                    data-testid="billing-login-form"
                    class="mt-6 space-y-4"
                    @submit.prevent="submit"
                >
                    <div class="space-y-1.5">
                        <label
                            for="billing-email"
                            class="block text-xs font-medium text-slate-700 sm:text-sm"
                        >
                            Email
                        </label>
                        <input
                            id="billing-email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            data-testid="input-billing-email"
                            placeholder="billing@tamarenja.desa.id"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                        />
                        <p
                            v-if="form.errors.email"
                            data-testid="error-billing-email"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="billing-password"
                            class="block text-xs font-medium text-slate-700 sm:text-sm"
                        >
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                id="billing-password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                data-testid="input-billing-password"
                                placeholder="Masukkan kata sandi"
                                class="h-10 w-full rounded-md border border-slate-300 bg-white pl-3 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                            />
                            <button
                                type="button"
                                tabindex="-1"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p
                            v-if="form.errors.password"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                        />
                        <span>Ingat sesi masuk</span>
                    </label>

                    <BaseButton
                        type="submit"
                        variant="primary"
                        class="h-10 w-full"
                        data-testid="btn-billing-login-submit"
                        :loading="form.processing"
                        :disabled="form.processing"
                    >
                        <span>Masuk</span>
                    </BaseButton>
                </form>
            </div>

            <div class="mt-4 text-center">
                <Link
                    href="/tagihan"
                    data-testid="billing-login-back-tagihan"
                    class="inline-flex items-center gap-1.5 text-xs text-slate-500 transition-colors hover:text-slate-900"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Kembali ke Halaman Tagihan</span>
                </Link>
            </div>
        </main>
    </div>
</template>
