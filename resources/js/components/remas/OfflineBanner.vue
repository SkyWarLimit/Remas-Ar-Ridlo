<script setup lang="ts">
import { WifiOff, X } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';

const isOffline = ref(false);
const dismissed = ref(false);

const syncOnlineState = () => {
    const offline = typeof navigator !== 'undefined' ? !navigator.onLine : false;
    isOffline.value = offline;
    if (offline) {
        dismissed.value = false;
    }
};

onMounted(() => {
    syncOnlineState();
    window.addEventListener('online', syncOnlineState);
    window.addEventListener('offline', syncOnlineState);
});

onUnmounted(() => {
    window.removeEventListener('online', syncOnlineState);
    window.removeEventListener('offline', syncOnlineState);
});
</script>

<template>
    <div
        v-if="isOffline && !dismissed"
        class="no-print border-b border-[#FDE68A] bg-[#FFFBEB] px-4 py-2.5 text-sm text-[#92400E]"
    >
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">
            <div class="flex items-center gap-2 font-medium">
                <WifiOff class="h-4 w-4 shrink-0 text-[#D97706]" />
                <span>Koneksi terputus — pastikan sinyal aktif sebelum menyimpan data.</span>
            </div>
            <button
                type="button"
                class="rounded-lg p-1 hover:bg-[#FEF3C7]"
                aria-label="Tutup peringatan"
                @click="dismissed = true"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>