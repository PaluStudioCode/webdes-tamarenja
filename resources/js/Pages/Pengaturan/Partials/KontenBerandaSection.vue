<script setup>
import { computed } from 'vue';
import {
    ExternalLink,
    ImagePlus,
    Plus,
    RotateCcw,
    Trash2,
} from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';

const props = defineProps({
    formState: {
        type: Object,
        required: true,
    },
    formErrors: {
        type: Object,
        default: () => ({}),
    },
    heroPreviewUrl: {
        type: String,
        default: '/images/hero-desa.jpg',
    },
    hasSavedCustomHero: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['hero-change', 'hero-reset', 'hero-undo-reset']);

const heroStatusLabel = computed(() => {
    if (props.formState.hero_background) {
        return 'Pratinjau Gambar Baru';
    }
    if (props.formState.hapus_hero_background) {
        return 'Akan Dikembalikan ke Bawaan';
    }
    if (props.hasSavedCustomHero) {
        return 'Gambar Kustom Aktif';
    }
    return 'Gambar Bawaan Desa';
});

const canResetHero = computed(
    () =>
        Boolean(props.formState.hero_background) ||
        (props.hasSavedCustomHero && !props.formState.hapus_hero_background),
);

function addMisiRow() {
    props.formState.misi.push('');
}

function removeMisiRow(index) {
    props.formState.misi.splice(index, 1);
}
</script>

<template>
    <div
        data-testid="profil-panel-konten-publik"
        class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white"
    >
        <!-- Sub-blok 1: Gambar Latar Hero Beranda Publik -->
        <div class="p-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Gambar Latar Hero Beranda
                    </h2>
                    <p class="text-xs text-slate-500">
                        Ditampilkan sebagai latar belakang utama di bagian atas
                        Beranda Publik dengan lapisan gradasi gelap otomatis
                        agar teks tetap kontras.
                    </p>
                </div>
                <a
                    href="/#beranda"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100"
                >
                    <ExternalLink class="h-3.5 w-3.5" />
                    <span>Lihat Hero di Publik</span>
                </a>
            </div>

            <!-- Pratinjau Lebar Hero Section -->
            <div
                data-testid="hero-bg-preview"
                class="relative h-44 w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-900 sm:h-52"
            >
                <img
                    :src="heroPreviewUrl"
                    alt="Pratinjau Gambar Latar Hero Beranda"
                    data-testid="hero-bg-preview-img"
                    class="h-full w-full object-cover object-center"
                />
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/75 to-slate-900/45"
                ></div>

                <span
                    data-testid="hero-bg-status-label"
                    class="absolute right-3 top-3 rounded-md bg-slate-900/80 px-2.5 py-1 text-[11px] font-medium text-slate-100 backdrop-blur-xs"
                >
                    {{ heroStatusLabel }}
                </span>

                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 p-4 sm:p-5"
                >
                    <p
                        class="text-[10px] font-semibold uppercase tracking-widest text-blue-300"
                    >
                        Pemerintah Desa {{ formState.nama_desa || 'Tamarenja' }}
                        &bull; Kec.
                        {{ formState.kecamatan || 'Sindue Tobata' }}
                    </p>
                    <p
                        class="mt-1 text-base font-bold leading-snug text-white sm:text-lg"
                    >
                        Portal Resmi Pemerintah Desa
                        {{ formState.nama_desa || 'Tamarenja' }}
                    </p>
                </div>
            </div>

            <!-- Tombol Unggah & Reset Gambar Hero -->
            <div class="mt-3.5 flex flex-wrap items-center gap-2.5">
                <label
                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                >
                    <ImagePlus class="h-4 w-4" />
                    <span>Ganti Gambar Hero</span>
                    <input
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp"
                        data-testid="input-hero-background"
                        class="hidden"
                        @change="emit('hero-change', $event)"
                    />
                </label>

                <button
                    v-if="canResetHero"
                    type="button"
                    data-testid="reset-hero-background-btn"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100"
                    @click="emit('hero-reset')"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                    <span>
                        {{
                            formState.hero_background && !hasSavedCustomHero
                                ? 'Batalkan Pilihan'
                                : 'Gunakan Gambar Bawaan'
                        }}
                    </span>
                </button>

                <button
                    v-else-if="
                        formState.hapus_hero_background && hasSavedCustomHero
                    "
                    type="button"
                    data-testid="undo-reset-hero-background-btn"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 px-3 text-xs font-medium text-blue-700 transition-colors hover:bg-blue-100"
                    @click="emit('hero-undo-reset')"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                    <span>Batal Reset</span>
                </button>
            </div>

            <p
                v-if="formErrors.hero_background"
                data-testid="error-hero-background"
                class="mt-1.5 text-xs text-red-600"
            >
                {{ formErrors.hero_background }}
            </p>
            <p v-else class="mt-1.5 text-[11px] text-slate-500">
                Format JPG, PNG, atau WEBP (maks. 5 MB). Disarankan foto
                panorama lanskap minimal 1600&times;900 piksel — otomatis
                dioptimalkan ke <strong>WebP</strong>.
            </p>
        </div>

        <!-- Sub-blok 2: Sambutan, Visi & Misi Beranda Publik -->
        <div class="p-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Sambutan, Visi &amp; Misi Beranda Publik
                    </h2>
                    <p class="text-xs text-slate-500">
                        Teks sambutan tampil di Hero Beranda, sedangkan Visi,
                        Misi, Sejarah, dan Potensi tampil pada seksi Profil
                        Desa.
                    </p>
                </div>
                <a
                    href="/#profil"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100"
                >
                    <ExternalLink class="h-3.5 w-3.5" />
                    <span>Lihat di Publik</span>
                </a>
            </div>

            <div class="space-y-4">
                <div>
                    <label
                        for="sambutan_kepala_desa"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Sambutan Singkat Kepala Desa (Hero Beranda)
                    </label>
                    <textarea
                        id="sambutan_kepala_desa"
                        v-model="formState.sambutan_kepala_desa"
                        rows="2"
                        class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="visi"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Visi Pemerintah Desa
                    </label>
                    <textarea
                        id="visi"
                        v-model="formState.visi"
                        rows="2"
                        class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <label class="block text-sm font-medium text-slate-700">
                            Butir Misi Pemerintah Desa
                        </label>
                        <BaseButton
                            type="button"
                            variant="secondary"
                            size="sm"
                            data-testid="add-misi-btn"
                            @click="addMisiRow"
                        >
                            <Plus class="h-4 w-4" />
                            <span>Tambah Butir Misi</span>
                        </BaseButton>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="(_, index) in formState.misi"
                            :key="`misi-${index}`"
                            class="flex items-center gap-2"
                        >
                            <span
                                class="w-6 text-right text-xs font-semibold tabular-nums text-slate-500"
                            >
                                {{ index + 1 }}.
                            </span>
                            <input
                                v-model="formState.misi[index]"
                                type="text"
                                :data-testid="`input-misi-${index}`"
                                class="h-9 flex-1 rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                            <button
                                type="button"
                                :data-testid="`remove-misi-${index}`"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-red-50 hover:text-red-600"
                                @click="removeMisiRow(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sub-blok 3: Sejarah & Potensi Unggulan Desa -->
        <div class="p-6">
            <h3 class="mb-4 text-sm font-semibold text-slate-900">
                Sejarah &amp; Potensi Unggulan Desa
            </h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label
                        for="sejarah_singkat"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Sejarah Singkat Desa
                    </label>
                    <textarea
                        id="sejarah_singkat"
                        v-model="formState.sejarah_singkat"
                        rows="4"
                        class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="potensi_unggulan"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Potensi Ekonomi &amp; Unggulan Desa
                    </label>
                    <textarea
                        id="potensi_unggulan"
                        v-model="formState.potensi_unggulan"
                        rows="4"
                        class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
