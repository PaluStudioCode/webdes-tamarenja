<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    target: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const confirm = useConfirm();
const alasanPenolakan = ref('');

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            alasanPenolakan.value =
                'Data permohonan belum lengkap, silakan hadir ke loket Kantor Desa.';
        }
    },
    { immediate: true },
);

async function submitTolak() {
    if (!props.target || !alasanPenolakan.value.trim()) {
        return;
    }

    const ok = await confirm.ask({
        title: 'Tolak Permohonan Surat Online?',
        message: `Permohonan "${props.target.jenis_surat_label}" dari ${props.target.nama_pemohon} akan ditandai sebagai Ditolak.`,
        confirmText: 'Ya, Tolak Permohonan',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (!ok) {
        return;
    }

    router.patch(
        `/panel/persuratan/antrean/${props.target.id}/tolak`,
        {
            alasan_penolakan: alasanPenolakan.value.trim(),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                emit('close');
            },
        },
    );
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Tolak Permohonan Surat Online"
        max-width="md"
        @close="emit('close')"
    >
        <div class="space-y-4">
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-slate-700">
                    Alasan Penolakan <span class="text-red-600">*</span>
                </label>
                <textarea
                    v-model="alasanPenolakan"
                    rows="3"
                    data-testid="input-alasan-penolakan"
                    class="w-full rounded-md border border-slate-300 bg-white p-3 text-sm text-slate-900"
                />
            </div>
            <div class="flex items-center justify-end gap-2">
                <BaseButton variant="outline" @click="emit('close')">
                    Batal
                </BaseButton>
                <BaseButton
                    variant="destructive"
                    data-testid="btn-submit-tolak"
                    @click="submitTolak"
                >
                    Tolak Permohonan
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
