<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { computed } from 'vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';
import FlashToast from '@/components/remas/FlashToast.vue';
import ThemeToggle from '@/components/remas/ThemeToggle.vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();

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

const orgName = computed(() => branding.value.organization_name || 'Remas Ar-Ridlo');
const mosqueName = computed(() => branding.value.mosque_name || 'Masjid Ar-Ridlo');
const currentYear = new Date().getFullYear();
</script>

<template>
    <div class="bg-canvas-remas relative flex min-h-screen flex-col overflow-hidden text-[#1C1917]">
        <!-- Dekorasi glow ambient halus -->
        <div
            class="pointer-events-none fixed -top-24 -left-24 h-80 w-80 rounded-full bg-[#059669]/10 blur-3xl"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none fixed -right-24 -bottom-24 h-80 w-80 rounded-full bg-[#D97706]/10 blur-3xl"
            aria-hidden="true"
        />

        <!-- Top Bar -->
        <header class="relative z-10 mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-4 sm:px-6 sm:py-5">
            <Link
                href="/"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white/90 px-3.5 py-2 text-xs font-semibold text-[#57534E] backdrop-blur-sm transition hover:border-[#065F46]/40 hover:text-[#065F46] sm:text-sm"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Kembali ke Beranda</span>
            </Link>

            <ThemeToggle />
        </header>

        <!-- Centered Auth Card -->
        <main class="relative z-10 flex flex-1 flex-col items-center justify-center px-4 pt-2 pb-10 sm:px-6">
            <div class="w-full max-w-[440px] overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm">
                <div class="bg-accent-strip h-1.5 w-full" />

                <div class="p-6 sm:p-8">
                    <!-- Dual Logo dari Settings: Remas & Masjid -->
                    <div class="mb-5 flex flex-col items-center text-center">
                        <div class="mb-3.5 flex items-center justify-center gap-3">
                            <BrandLogo variant="remas" size="lg" rounded="full" />
                            <span class="h-8 w-px bg-[#E7E5E4]" aria-hidden="true" />
                            <BrandLogo variant="mosque" size="lg" rounded="full" />
                        </div>

                        <p class="text-base font-extrabold tracking-tight text-[#1C1917]">
                            {{ orgName }}
                        </p>
                        <p class="mt-0.5 text-xs font-medium text-[#57534E]">
                            {{ mosqueName }}
                        </p>
                    </div>

                    <!-- Opsional: tampil otomatis untuk halaman auth lain jika mengirim title/description -->
                    <div v-if="title || description" class="mb-5 text-center">
                        <h1 v-if="title" class="text-xl font-extrabold tracking-tight text-[#1C1917]">
                            {{ title }}
                        </h1>
                        <p v-if="description" class="mt-1 text-sm text-[#57534E]">
                            {{ description }}
                        </p>
                    </div>

                    <slot />
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-[#78716C]">
                &copy; {{ currentYear }} {{ orgName }} &bull; {{ mosqueName }}
            </p>
        </main>

        <FlashToast />
    </div>
</template>