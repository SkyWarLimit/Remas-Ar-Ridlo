<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, HeartHandshake, Home, LogIn, Menu, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import FlashToast from '@/components/remas/FlashToast.vue';
import OfflineBanner from '@/components/remas/OfflineBanner.vue';
import ThemeToggle from '@/components/remas/ThemeToggle.vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';

const branding = computed(() => (page.props.branding as Record<string, string | null> | undefined) ?? {});
const page = usePage();
const mobileMenuOpen = ref(false);

const currentUser = computed(() => (page.props.auth as Record<string, any> | undefined)?.user ?? null);
const currentUrl = computed(() => page.url.split('?')[0]);

const navLinks = [
    { label: 'Beranda', href: '/', icon: Home },
    { label: 'Ajukan Zakat', href: '/ajukan-zakat', icon: HeartHandshake },
    { label: 'Jadwal Takjil', href: '/jadwal-takjil', icon: CalendarDays },
];

const isActive = (href: string) => {
    if (href === '/') return currentUrl.value === '/';
    return currentUrl.value.startsWith(href);
};
</script>

<template>
    <div class="bg-canvas-remas flex min-h-screen flex-col text-[#1C1917]">
        <OfflineBanner />

        <header class="no-print sticky top-0 z-40 border-b border-[#E7E5E4]/80 bg-white/85 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <Link href="/" class="flex items-center gap-2.5">
                    <BrandLogo variant="remas" size="md" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-[#1C1917]">{{ branding.organization_name || 'Remas Ar-Ridlo' }}</p>
                        <p class="text-[11px] font-medium text-[#57534E]">{{ branding.mosque_name || 'Masjid Ar-Ridlo' }}</p>
                    </div>
                </Link>

                <nav class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-xl px-3.5 py-2 text-sm font-semibold transition"
                        :class="
                            isActive(item.href)
                                ? 'bg-[#ECFDF5] text-[#065F46]'
                                : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                        "
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="hidden items-center gap-2 md:flex">
                    <Link
                        v-if="currentUser"
                        href="/dashboard"
                        class="btn-emerald inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-semibold transition"
                    >
                        Dashboard
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-4 py-2 text-sm font-semibold text-[#1C1917] transition hover:border-[#065F46]/40 hover:bg-[#ECFDF5] hover:text-[#065F46]"
                    >
                        <LogIn class="h-4 w-4" />
                        Masuk Pengurus
                    </Link>
                    <ThemeToggle />
                </div>

                <div class="flex items-center gap-2 md:hidden">
                    <ThemeToggle />
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E7E5E4] text-[#57534E]"
                        aria-label="Menu"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="h-5 w-5" />
                        <Menu v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <div v-if="mobileMenuOpen" class="border-t border-[#E7E5E4] bg-white px-4 py-3 md:hidden">
                <nav class="flex flex-col gap-1">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold"
                        :class="isActive(item.href) ? 'bg-[#ECFDF5] text-[#065F46]' : 'text-[#57534E]'"
                        @click="mobileMenuOpen = false"
                    >
                        <component :is="item.icon" class="h-4 w-4" />
                        {{ item.label }}
                    </Link>
                    <div class="my-1 border-t border-[#E7E5E4]" />
                    <Link
                        :href="currentUser ? '/dashboard' : '/login'"
                        class="btn-emerald flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                        @click="mobileMenuOpen = false"
                    >
                        <LogIn class="h-4 w-4" />
                        {{ currentUser ? 'Buka Dashboard' : 'Masuk Pengurus' }}
                    </Link>
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <slot />
            </div>
        </main>

        <footer class="no-print border-t border-[#E7E5E4]/80 bg-white/60">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-[#57534E] sm:flex-row sm:px-6 lg:px-8">
                <p class="font-medium">Remaja Masjid Ar-Ridlo • Portal Layanan &amp; Transparansi Zakat</p>
                <p>Data publik disamarkan demi privasi jamaah</p>
            </div>
        </footer>

        <FlashToast />
    </div>
</template>