<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, X } from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';

const page = usePage();
const visible = ref(false);
const message = ref('');
const variant = ref<'success' | 'error'>('success');
let timer: ReturnType<typeof setTimeout> | null = null;

const flash = computed(() => (page.props.flash as Record<string, any> | undefined) ?? {});

const clearTimer = () => {
    if (timer) {
        clearTimeout(timer);
        timer = null;
    }
};

const showToast = (text: string, type: 'success' | 'error') => {
    clearTimer();
    message.value = text;
    variant.value = type;
    visible.value = true;
    timer = setTimeout(() => {
        visible.value = false;
    }, 5000);
};

watch(
    () => [flash.value.success, flash.value.error],
    ([successMsg, errorMsg]) => {
        if (errorMsg) {
            showToast(String(errorMsg), 'error');
        } else if (successMsg) {
            showToast(String(successMsg), 'success');
        }
    },
    { immediate: true },
);

onUnmounted(clearTimer);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="visible"
            class="no-print fixed right-4 bottom-20 z-50 flex max-w-sm items-start gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-md lg:bottom-6"
            :class="
                variant === 'success'
                    ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                    : 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'
            "
            role="status"
        >
            <CheckCircle2 v-if="variant === 'success'" class="mt-0.5 h-5 w-5 shrink-0 text-[#059669]" />
            <AlertCircle v-else class="mt-0.5 h-5 w-5 shrink-0 text-[#DC2626]" />
            <p class="leading-snug">{{ message }}</p>
            <button
                type="button"
                class="ml-auto rounded-lg p-0.5 opacity-70 hover:opacity-100"
                aria-label="Tutup notifikasi"
                @click="visible = false"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    </Transition>
</template>