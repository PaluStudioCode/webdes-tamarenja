<script setup>
import { ExternalLink, Plus, Trash2 } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';

const props = defineProps({
    formState: {
        type: Object,
        required: true,
    },
});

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
