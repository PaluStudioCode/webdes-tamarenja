<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    subtext: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'neutral',
        validator: (val) =>
            ['neutral', 'emerald', 'amber', 'red', 'blue'].includes(val),
    },
    icon: {
        type: [Object, Function],
        default: null,
    },
    href: {
        type: String,
        default: '',
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const SUBTEXT_TONE_CLASSES = {
    neutral: 'text-slate-600',
    emerald: 'text-emerald-700 font-medium',
    amber: 'text-amber-700 font-medium',
    red: 'text-red-700 font-medium',
    blue: 'text-blue-700 font-medium',
};

const subtextClass = computed(
    () => SUBTEXT_TONE_CLASSES[props.tone] || SUBTEXT_TONE_CLASSES.neutral,
);
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href || undefined"
        data-testid="stat-card"
        :class="[
            'block rounded-lg border border-slate-200 bg-white p-5 shadow-xs',
            href
                ? 'group transition-colors hover:border-blue-300 hover:bg-blue-50/20 focus:outline-none focus:ring-2 focus:ring-blue-600/20'
                : '',
        ]"
    >
        <div class="flex items-start justify-between gap-3">
            <p
                data-testid="stat-card-label"
                :class="[
                    'text-xs font-medium uppercase tracking-wider text-slate-500',
                    href ? 'transition-colors group-hover:text-blue-700' : '',
                ]"
            >
                {{ label }}
            </p>

            <component
                :is="icon"
                v-if="icon"
                :class="[
                    'h-5 w-5 shrink-0 text-slate-400',
                    href ? 'transition-colors group-hover:text-blue-600' : '',
                ]"
                :stroke-width="1.75"
            />
        </div>

        <template v-if="loading">
            <div
                data-testid="stat-card-skeleton"
                role="status"
                aria-busy="true"
                class="mt-2 space-y-2"
            >
                <SkeletonBlock class="h-7 w-28" />
                <SkeletonBlock v-if="subtext" class="h-3.5 w-40 max-w-full" />
                <span class="sr-only">Memuat ringkasan...</span>
            </div>
        </template>

        <template v-else>
            <p
                data-testid="stat-card-value"
                class="mt-2 text-2xl font-semibold tabular-nums text-slate-900"
            >
                {{ value }}
            </p>

            <p
                v-if="subtext"
                data-testid="stat-card-subtext"
                :class="['mt-1.5 text-xs tabular-nums', subtextClass]"
            >
                {{ subtext }}
            </p>
        </template>
    </component>
</template>
