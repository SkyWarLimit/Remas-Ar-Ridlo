<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'remas' | 'mosque';
        size?: 'sm' | 'md' | 'lg' | 'xl';
        rounded?: 'lg' | 'xl' | '2xl' | 'full';
        fallbackText?: string;
    }>(),
    {
        variant: 'remas',
        size: 'md',
        rounded: 'xl',
    },
);

const page = usePage();
const imgError = ref(false);

const branding = computed(
    () =>
        (page.props.branding as
            | {
                  organization_name?: string;
                  mosque_name?: string;
                  logo_url?: string | null;
                  mosque_logo_url?: string | null;
              }
            | undefined) ?? {},
);

const src = computed(() =>
    props.variant === 'mosque' ? branding.value.mosque_logo_url : branding.value.logo_url,
);

watch(src, () => {
    imgError.value = false;
});

const altText = computed(() =>
    props.variant === 'mosque'
        ? branding.value.mosque_name || 'Logo Masjid Ar-Ridlo'
        : branding.value.organization_name || 'Logo Remas Ar-Ridlo',
);

const computedFallback = computed(() => {
    if (props.fallbackText) return props.fallbackText;
    return props.variant === 'mosque' ? 'MA' : 'RA';
});

const sizeClass = computed(() => {
    switch (props.size) {
        case 'sm':
            return 'h-8 w-8 text-xs';
        case 'lg':
            return 'h-12 w-12 text-base';
        case 'xl':
            return 'h-16 w-16 text-lg';
        default:
            return 'h-9 w-9 text-sm';
    }
});

const roundedClass = computed(() => {
    switch (props.rounded) {
        case 'lg':
            return 'rounded-lg';
        case '2xl':
            return 'rounded-2xl';
        case 'full':
            return 'rounded-full';
        default:
            return 'rounded-xl';
    }
});
</script>

<template>
    <div
        class="flex shrink-0 items-center justify-center overflow-hidden"
        :class="[
            sizeClass,
            roundedClass,
            src && !imgError
                ? 'border border-[#E7E5E4] bg-white p-0.5 shadow-sm'
                : 'bg-hero-remas font-extrabold text-white shadow-sm',
        ]"
    >
        <img
            v-if="src && !imgError"
            :src="src"
            :alt="altText"
            class="h-full w-full object-contain"
            @error="imgError = true"
        />
        <span v-else>{{ computedFallback }}</span>
    </div>
</template>