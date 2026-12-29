<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    value: string;
    label?: string;
}>();

const badgeStyle = computed(() => {
    const styles: Record<string, { bg: string; dot: string; defaultLabel: string }> = {
        verified: {
            bg: 'bg-[#ECFDF5] text-[#065F46] border border-[#A7F3D0]',
            dot: 'bg-[#059669]',
            defaultLabel: 'Terverifikasi',
        },
        pending: {
            bg: 'bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]',
            dot: 'bg-[#D97706]',
            defaultLabel: 'Menunggu',
        },
        rejected: {
            bg: 'bg-[#FEF2F2] text-[#B91C1C] border border-[#FECACA]',
            dot: 'bg-[#DC2626]',
            defaultLabel: 'Ditolak',
        },
        published: {
            bg: 'bg-[#ECFDF5] text-[#065F46] border border-[#A7F3D0]',
            dot: 'bg-[#059669]',
            defaultLabel: 'Tayang',
        },
        draft: {
            bg: 'bg-[#F5F5F4] text-[#57534E] border border-[#E7E5E4]',
            dot: 'bg-[#78716C]',
            defaultLabel: 'Draf',
        },
        completed: {
            bg: 'bg-[#F0FDFA] text-[#0F766E] border border-[#99F6E4]',
            dot: 'bg-[#0D9488]',
            defaultLabel: 'Selesai',
        },
        cancelled: {
            bg: 'bg-[#FEF2F2] text-[#B91C1C] border border-[#FECACA]',
            dot: 'bg-[#DC2626]',
            defaultLabel: 'Dibatalkan',
        },
        beras: {
            bg: 'bg-[#F5F5F4] text-[#44403C] border border-[#E7E5E4]',
            dot: 'bg-[#D97706]',
            defaultLabel: 'Beras',
        },
        uang: {
            bg: 'bg-[#ECFDF5] text-[#065F46] border border-[#A7F3D0]',
            dot: 'bg-[#059669]',
            defaultLabel: 'Uang',
        },
        kombinasi: {
            bg: 'bg-[#F0FDFA] text-[#0F766E] border border-[#99F6E4]',
            dot: 'bg-[#0D9488]',
            defaultLabel: 'Kombinasi',
        },
    };

    return (
        styles[props.value] ?? {
            bg: 'bg-[#F5F5F4] text-[#57534E] border border-[#E7E5E4]',
            dot: 'bg-[#78716C]',
            defaultLabel: props.value,
        }
    );
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap"
        :class="badgeStyle.bg"
    >
        <span class="h-1.5 w-1.5 rounded-full" :class="badgeStyle.dot" />
        {{ label ?? badgeStyle.defaultLabel }}
    </span>
</template>