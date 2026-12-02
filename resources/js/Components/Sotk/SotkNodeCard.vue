<script setup>
import { computed } from 'vue';
import { Pencil, User } from 'lucide-vue-next';

const props = defineProps({
    person: {
        type: Object,
        required: true,
    },
    variant: {
        type: String,
        default: 'staff-row',
        validator: (val) =>
            [
                'kades',
                'bpd-leader',
                'sekdes',
                'bpd-member',
                'staff-row',
                'staf-compact',
            ].includes(val),
    },
    interactive: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['select']);

const VARIANT_META = {
    kades: {
        headerTitle: 'Kepala Desa',
        headerClass:
            'bg-blue-700 px-2 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-white',
        cardClass:
            'w-full max-w-[260px] border-2 border-blue-700 shadow-sm hover:shadow-md lg:w-60 lg:max-w-none',
        badgeTop: 'top-9',
        photoWrapClass: 'h-40 px-3 pt-2.5 sm:h-48 sm:pt-3',
        imgClass: 'drop-shadow-md duration-300',
        placeholderWrapClass: 'h-16 w-16',
        placeholderIconClass: 'h-8 w-8',
        bodyClass: 'p-3 sm:p-3.5',
        nameClass: 'text-sm leading-tight',
        roleClass: 'text-xs font-semibold text-blue-700',
        showNip: true,
    },
    'bpd-leader': {
        headerTitle: 'Badan Permusyawaratan Desa',
        headerClass:
            'bg-slate-800 px-2 py-1.5 text-center text-[11px] font-bold uppercase tracking-wider text-white sm:text-xs',
        cardClass:
            'w-full max-w-[252px] border-2 border-slate-700 shadow-sm hover:shadow-md lg:w-56 lg:max-w-none',
        badgeTop: 'top-9',
        photoWrapClass: 'h-40 px-3 pt-2.5 sm:h-48 sm:pt-3',
        imgClass: 'drop-shadow-md duration-300',
        placeholderWrapClass: 'h-16 w-16',
        placeholderIconClass: 'h-8 w-8',
        bodyClass: 'p-3 sm:p-3.5',
        nameClass: 'text-sm leading-tight',
        roleClass: 'text-xs font-semibold text-slate-700',
        showNip: true,
    },
    sekdes: {
        headerTitle: 'Sekretaris Desa',
        headerClass:
            'bg-slate-100 px-2 py-1 text-center text-xs font-bold uppercase tracking-wider text-slate-700',
        cardClass:
            'w-full max-w-[240px] border border-slate-300 shadow-sm hover:border-blue-400 hover:shadow-md lg:w-56 lg:max-w-none',
        badgeTop: 'top-8',
        photoWrapClass: 'h-36 px-2 pt-2 sm:h-40',
        imgClass: 'drop-shadow-sm duration-300',
        placeholderWrapClass: 'h-12 w-12',
        placeholderIconClass: 'h-6 w-6',
        bodyClass: 'p-2.5',
        nameClass: 'text-xs leading-snug sm:text-sm lg:truncate',
        roleClass: 'text-[11px] font-semibold text-blue-700',
        showNip: true,
    },
    'bpd-member': {
        headerTitle: null,
        headerClass: '',
        cardClass:
            'flex h-full w-full flex-col border border-slate-200 shadow-sm hover:border-blue-300 hover:shadow-md lg:block lg:h-auto lg:w-52',
        badgeTop: 'top-2',
        photoWrapClass: 'h-28 shrink-0 px-2 pt-2 sm:h-36',
        imgClass: 'drop-shadow-sm duration-200',
        placeholderWrapClass: 'h-10 w-10',
        placeholderIconClass: 'h-5 w-5',
        bodyClass: 'flex flex-1 flex-col justify-center p-2 sm:p-2.5 lg:block',
        nameClass: 'text-xs leading-snug lg:truncate',
        roleClass:
            'text-[11px] font-medium leading-snug text-slate-600 lg:truncate',
        showNip: false,
    },
    'staff-row': {
        headerTitle: null,
        headerClass: '',
        cardClass:
            'flex h-full w-full flex-col border border-slate-200 shadow-sm hover:border-blue-300 hover:shadow-md lg:h-[216px] lg:w-52 lg:justify-between',
        badgeTop: 'top-2',
        photoWrapClass: 'h-28 shrink-0 px-2 pt-2 sm:h-36',
        imgClass: 'drop-shadow-sm duration-200',
        placeholderWrapClass: 'h-10 w-10',
        placeholderIconClass: 'h-5 w-5',
        bodyClass: 'flex flex-1 flex-col justify-center p-2 sm:p-2.5 lg:block',
        nameClass: 'text-xs leading-snug lg:truncate',
        roleClass:
            'text-[11px] font-medium leading-snug text-slate-600 lg:truncate',
        showNip: false,
    },
};

const meta = computed(() => VARIANT_META[props.variant] || VARIANT_META['staff-row']);
</script>

<template>
    <article
        v-if="variant === 'staf-compact'"
        :data-testid="
            interactive ? `sotk-chart-card-${person.id}` : 'beranda-sotk-card'
        "
        :class="[
            'group relative w-[calc(50%_-_0.35rem)] max-w-[216px] overflow-hidden rounded-lg border border-slate-200 bg-white p-2.5 text-center shadow-sm sm:w-48 sm:max-w-none sm:p-3',
            interactive
                ? 'cursor-pointer border-amber-300 hover:ring-2 hover:ring-amber-400'
                : '',
        ]"
        @click="emit('select', person)"
    >
        <p class="text-xs font-bold leading-snug text-slate-900 lg:truncate">
            {{ person.nama_lengkap }}
        </p>
        <p class="mt-0.5 text-[11px] leading-snug text-slate-500 lg:truncate">
            {{ person.jabatan }}
        </p>
    </article>

    <article
        v-else
        :data-testid="
            interactive ? `sotk-chart-card-${person.id}` : 'beranda-sotk-card'
        "
        :class="[
            'group relative overflow-hidden rounded-lg bg-white transition-all',
            meta.cardClass,
            interactive
                ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                : '',
        ]"
        @click="emit('select', person)"
    >
        <div v-if="meta.headerTitle" :class="meta.headerClass">
            {{ meta.headerTitle }}
        </div>

        <span
            v-if="interactive"
            :class="[
                'absolute left-2 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200',
                meta.badgeTop,
            ]"
        >
            #{{ person.urutan }}
        </span>
        <span
            v-if="interactive"
            :class="[
                'absolute right-2 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100',
                meta.badgeTop,
            ]"
        >
            <Pencil class="h-2.5 w-2.5" />
            Edit
        </span>

        <div
            :class="[
                'relative flex w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white',
                meta.photoWrapClass,
            ]"
        >
            <img
                v-if="person.foto_url"
                :src="person.foto_url"
                :alt="person.nama_lengkap"
                :class="[
                    'h-full max-w-full w-auto object-contain object-bottom transition-transform group-hover:scale-105',
                    meta.imgClass,
                ]"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center text-slate-300"
            >
                <div
                    :class="[
                        'flex items-center justify-center rounded-full bg-slate-100 text-slate-400',
                        meta.placeholderWrapClass,
                    ]"
                >
                    <User :class="meta.placeholderIconClass" />
                </div>
            </div>
        </div>

        <div
            :class="[
                'border-t border-slate-100 bg-white text-center',
                meta.bodyClass,
            ]"
        >
            <p
                :class="['font-bold text-slate-900', meta.nameClass]"
                :title="person.nama_lengkap"
            >
                {{ person.nama_lengkap }}
            </p>
            <p
                :class="['mt-0.5', meta.roleClass]"
                :title="person.jabatan"
            >
                {{ person.jabatan }}
            </p>
            <p
                v-if="meta.showNip && person.nip_niap"
                class="mt-0.5 font-mono text-[10px] text-slate-400"
            >
                NIP: {{ person.nip_niap }}
            </p>
        </div>
    </article>
</template>
