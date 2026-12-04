<script setup>
import { ref, watch } from 'vue';
import { Printer } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import LogoKopSelector from '@/Components/Persuratan/LogoKopSelector.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Pilih Logo Kop Surat',
    },
    subtitle: {
        type: String,
        default: '',
    },
    defaultLogo: {
        type: String,
        default: 'kabupaten',
    },
    confirmLabel: {
        type: String,
        default: 'Cetak PDF',
    },
});

const emit = defineEmits(['close', 'confirm']);

const selectedLogo = ref(
    props.defaultLogo === 'garuda' ? 'garuda' : 'kabupaten',
);

watch(
    () => [props.show, props.defaultLogo],
    ([isOpen, nextDefault]) => {
        if (isOpen) {
            selectedLogo.value =
                nextDefault === 'garuda' ? 'garuda' : 'kabupaten';
        }
    },
    { immediate: true },
);

function handleConfirm() {
    const chosen = selectedLogo.value === 'garuda' ? 'garuda' : 'kabupaten';
    emit('confirm', chosen);
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="title"
        :subtitle="subtitle"
        max-width="lg"
        @close="emit('close')"
    >
        <div data-testid="modal-pilih-logo-kop" class="space-y-5">
            <LogoKopSelector
                v-model="selectedLogo"
                label="Pilih logo yang akan dicetak di sisi kiri kop surat"
            />

            <div
                class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4"
            >
                <BaseButton
                    variant="outline"
                    type="button"
                    data-testid="btn-batal-pilih-logo-kop"
                    @click="emit('close')"
                >
                    Batal
                </BaseButton>
                <BaseButton
                    variant="primary"
                    type="button"
                    data-testid="btn-confirm-cetak-logo-kop"
                    @click="handleConfirm"
                >
                    <Printer class="h-4 w-4" />
                    <span>{{ confirmLabel }}</span>
                </BaseButton>
            </div>
        </div>
    </BaseModal>
</template>
