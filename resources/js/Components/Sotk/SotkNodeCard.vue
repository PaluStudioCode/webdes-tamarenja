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
            'bg-blue-700 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-white',
        cardClass:
            'w-60 border-2 border-blue-700 shadow-sm hover:shadow-md',
        badgeTop: 'top-9',
        photoWrapClass: 'h-48 px-3 pt-3',
        imgClass: 'drop-shadow-md duration-300',
        placeholderWrapClass: 'h-16 w-16',
        placeholderIconClass: 'h-8 w-8',
        bodyClass: 'p-3.5',
        nameClass: 'text-sm leading-tight',
        roleClass: 'text-xs font-semibold text-blue-700',
        showNip: true,
    },
    'bpd-leader': {
        headerTitle: 'Badan Permusyawaratan Desa',
        headerClass:
            'bg-slate-800 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-white',
        cardClass:
            'w-56 border-2 border-slate-700 shadow-sm hover:shadow-md',
        badgeTop: 'top-9',
        photoWrapClass: 'h-48 px-3 pt-3',
        imgClass: 'drop-shadow-md duration-300',
        placeholderWrapClass: 'h-16 w-16',
        placeholderIconClass: 'h-8 w-8',
        bodyClass: 'p-3.5',
        nameClass: 'text-sm leading-tight',
        roleClass: 'text-xs font-semibold text-slate-700',
        showNip: true,
    },
    sekdes: {
        headerTitle: 'Sekretaris Desa',
        headerClass:
            'bg-slate-100 py-1 text-center text-xs font-bold uppercase tracking-wider text-slate-700',
        cardClass:
            'w-56 border border-slate-300 shadow-sm hover:border-blue-400 hover:shadow-md',
        badgeTop: 'top-8',
        photoWrapClass: 'h-40 px-2 pt-2',
        imgClass: 'drop-shadow-sm duration-300',
        placeholderWrapClass: 'h-12 w-12',
        placeholderIconClass: 'h-6 w-6',
        bodyClass: 'p-2.5',
        nameClass: 'truncate text-xs sm:text-sm',
        roleClass: 'text-[11px] font-semibold text-blue-700',
        showNip: true,
    },
    'bpd-member': {
        headerTitle: null,
        headerClass: '',
        cardClass:
            'w-48 border border-slate-200 shadow-sm hover:border-blue-300 hover:shadow-md sm:w-52',
        badgeTop: 'top-2',
        photoWrapClass: 'h-36 px-2 pt-2',
        imgClass: 'drop-shadow-sm duration-200',
        placeholderWrapClass: 'h-10 w-10',
        placeholderIconClass: 'h-5 w-5',
        bodyClass: 'p-2.5',
        nameClass: 'truncate text-xs',
        roleClass: 'truncate text-[11px] font-medium text-slate-600',
        showNip: false,
    },
    'staff-row': {
        headerTitle: null,
        headerClass: '',
        cardClass:
            'flex h-[216px] w-48 flex-col justify-between border border-slate-200 shadow-sm hover:border-blue-300 hover:shadow-md sm:w-52',
        badgeTop: 'top-2',
        photoWrapClass: 'h-36 px-2 pt-2',
        imgClass: 'drop-shadow-sm duration-200',
        placeholderWrapClass: 'h-10 w-10',
        placeholderIconClass: 'h-5 w-5',
        bodyClass: 'p-2.5',
        nameClass: 'truncate text-xs',
        roleClass: 'truncate text-[11px] font-medium text-slate-600',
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
            'group relative w-48 overflow-hidden rounded-lg border border-slate-200 bg-white p-3 text-center shadow-sm',
            interactive
                ? 'cursor-pointer border-amber-300 hover:ring-2 hover:ring-amber-400'
                : '',
        ]"
        @click="emit('select', person)"
    >
        <p class="truncate text-xs font-bold text-slate-900">
            {{ person.nama_lengkap }}
        </p>
        <p class="truncate text-[11px] text-slate-500">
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
                    'h-full w-auto object-contain object-bottom transition-transform group-hover:scale-105',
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
