<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Building2, Check, Shield } from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: String,
        default: 'kabupaten',
    },
    label: {
        type: String,
        default: 'Pilihan Logo Kop Surat (Sisi Kiri)',
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

const page = usePage();
const profilDesa = computed(() => page.props?.profil_desa || {});

const options = computed(() => [
    {
        value: 'kabupaten',
        title: 'Logo Kabupaten',
        description: 'Lambang daerah di sisi kiri kop surat',
        imageUrl: profilDesa.value.logo_kabupaten_url || null,
        fallbackIcon: Building2,
    },
    {
        value: 'garuda',
        title: 'Logo Garuda',
        description: 'Lambang Garuda di sisi kiri kop surat',
        imageUrl: profilDesa.value.logo_url || null,
        fallbackIcon: Shield,
    },
]);

function selectOption(value) {
    emit('update:modelValue', value);
}
</script>

<template>
    <div class="space-y-1.5" data-testid="logo-kop-selector">
        <label class="block text-sm font-medium text-slate-700">
            {{ label }} <span class="text-red-600">*</span>
        </label>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <button
                v-for="opt in options"
                :key="opt.value"
                type="button"
                role="radio"
                :aria-checked="modelValue === opt.value"
                :data-testid="`opsi-logo-kop-${opt.value}`"
                :class="[
                    'flex items-center gap-3 rounded-lg border p-3 text-left transition-colors',
                    modelValue === opt.value
                        ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600'
                        : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50',
                ]"
                @click="selectOption(opt.value)"
            >
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white p-1"
                >
                    <img
                        v-if="opt.imageUrl"
                        :src="opt.imageUrl"
                        :alt="opt.title"
                        class="h-9 w-9 object-contain"
                    />
                    <component
                        :is="opt.fallbackIcon"
                        v-else
                        class="h-5 w-5 text-slate-400"
                    />
                </div>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-slate-900">
                        {{ opt.title }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ opt.description }}
                    </p>
                </div>

                <span
                    :class="[
                        'flex h-5 w-5 shrink-0 items-center justify-center rounded-full border',
                        modelValue === opt.value
                            ? 'border-blue-600 bg-blue-600 text-white'
                            : 'border-slate-300 bg-white',
                    ]"
                >
                    <Check v-if="modelValue === opt.value" class="h-3 w-3" />
                </span>
            </button>
        </div>

        <p v-if="error" class="text-xs font-medium text-red-600">
            {{ error }}
        </p>
    </div>
</template>
