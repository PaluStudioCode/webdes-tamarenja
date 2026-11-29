<script setup>
import { computed } from 'vue';

const props = defineProps({
    rounded: {
        type: String,
        default: 'md',
        validator: (val) => ['none', 'sm', 'md', 'lg', 'xl', 'full'].includes(val),
    },
});

const ROUNDED_CLASSES = {
    none: 'rounded-none',
    sm: 'rounded-sm',
    md: 'rounded-md',
    lg: 'rounded-lg',
    xl: 'rounded-xl',
    full: 'rounded-full',
};

const roundedClass = computed(
    () => ROUNDED_CLASSES[props.rounded] || ROUNDED_CLASSES.md,
);
</script>

<template>
    <div
        aria-hidden="true"
        :class="['skeleton-shimmer', roundedClass]"
    />
</template>
