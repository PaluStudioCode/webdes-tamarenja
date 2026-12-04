<script setup>
import { computed, nextTick, ref, watch } from 'vue';

const OTHER_SENTINEL = '__lainnya__';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: '-- Pilih --',
    },
    otherLabel: {
        type: String,
        default: 'Lainnya (Ketik manual)',
    },
    otherPlaceholder: {
        type: String,
        default: 'Ketik manual...',
    },
    id: {
        type: String,
        default: undefined,
    },
    selectTestId: {
        type: String,
        default: undefined,
    },
    customInputTestId: {
        type: String,
        default: undefined,
    },
    size: {
        type: String,
        default: 'md',
    },
    error: {
        type: String,
        default: '',
    },
    maxlength: {
        type: Number,
        default: 100,
    },
});

const emit = defineEmits(['update:modelValue']);

const customInputRef = ref(null);
const isOtherMode = ref(false);
let isInternalUpdate = false;

const normalizedOptions = computed(() =>
    (props.options || []).map((opt) =>
        typeof opt === 'string' ? { value: opt, label: opt } : opt,
    ),
);

const optionValues = computed(
    () => new Set(normalizedOptions.value.map((opt) => opt.value)),
);

function syncModeFromValue(val) {
    const trimmed = String(val ?? '').trim();
    if (!trimmed) {
        isOtherMode.value = false;
        return;
    }

    isOtherMode.value = !optionValues.value.has(trimmed);
}

watch(
    () => props.modelValue,
    (nextVal) => {
        if (isInternalUpdate) return;
        syncModeFromValue(nextVal);
    },
    { immediate: true },
);

const selectedValue = computed(() => {
    if (isOtherMode.value) {
        return OTHER_SENTINEL;
    }
    const current = String(props.modelValue ?? '').trim();
    return optionValues.value.has(current) ? current : '';
});

const controlClasses = computed(() => {
    const sizeCls =
        props.size === 'sm' ? 'h-9 px-2.5 text-xs' : 'h-10 px-3 text-sm';
    const borderCls = props.error
        ? 'border-red-500 focus:border-red-600 focus:ring-red-600'
        : 'border-slate-300 focus:border-blue-700 focus:ring-blue-700';

    return `w-full rounded-md border bg-white text-slate-900 ${sizeCls} ${borderCls}`;
});

function handleSelectChange(event) {
    const val = event.target.value;
    isInternalUpdate = true;

    if (val === OTHER_SENTINEL) {
        isOtherMode.value = true;
        if (optionValues.value.has(String(props.modelValue ?? '').trim())) {
            emit('update:modelValue', '');
        }
        nextTick(() => {
            isInternalUpdate = false;
            customInputRef.value?.focus();
        });
        return;
    }

    isOtherMode.value = false;
    emit('update:modelValue', val);
    nextTick(() => {
        isInternalUpdate = false;
    });
}

function handleCustomInput(event) {
    isInternalUpdate = true;
    isOtherMode.value = true;
    emit('update:modelValue', event.target.value);
    nextTick(() => {
        isInternalUpdate = false;
    });
}
</script>

<template>
    <div class="space-y-1.5">
        <select
            :id="id"
            :value="selectedValue"
            :data-testid="selectTestId"
            :class="controlClasses"
            @change="handleSelectChange"
        >
            <option value="">{{ placeholder }}</option>
            <option
                v-for="opt in normalizedOptions"
                :key="opt.value"
                :value="opt.value"
            >
                {{ opt.label }}
            </option>
            <option :value="OTHER_SENTINEL">{{ otherLabel }}</option>
        </select>

        <input
            v-if="isOtherMode"
            ref="customInputRef"
            type="text"
            :value="modelValue"
            :maxlength="maxlength"
            :placeholder="otherPlaceholder"
            :data-testid="customInputTestId"
            :class="controlClasses"
            @input="handleCustomInput"
        />
    </div>
</template>
