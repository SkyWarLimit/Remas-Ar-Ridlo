<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ChevronDown,
    HeartHandshake,
    Home,
    Info,
    LogIn,
    Menu,
    Search,
    Sparkles,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';
import FlashToast from '@/components/remas/FlashToast.vue';
import OfflineBanner from '@/components/remas/OfflineBanner.vue';
import ThemeToggle from '@/components/remas/ThemeToggle.vue';

interface ActivePeriodSummary {
    id: number;
    name: string;
    type: string | null;
    type_label: string | null;
}

const page = usePage();
const mobileMenuOpen = ref(false);
const periodMenuOpen = ref(false);
const periodDropdownRef = ref<HTMLElement | null>(null);

const branding = computed(() => (page.props.branding as Record<string, string | null> | undefined) ?? {});
const currentUser = computed(() => (page.props.auth as Record<string, any> | undefined)?.user ?? null);
const activePeriod = computed(
    () => (page.props.activePeriod as ActivePeriodSummary | null | undefined) ?? null,
);
const currentUrl = computed(() => page.url.split('?')[0]);

const effectivePeriodMode = computed<'ramadan' | 'idul_adha' | 'off_season'>(() => {
    const mode = page.props.periodMode as string | undefined;
    if (mode === 'ramadan' || mode === 'idul_adha' || mode === 'off_season') {
        return mode;
    }
    if (activePeriod.value?.type === 'ramadan' || activePeriod.value?.type === 'idul_adha') {
        return activePeriod.value.type;
    }
    return 'off_season';
});

const orgName = computed(() => branding.value.organization_name || 'Remas Ar-Ridlo');
const mosqueName = computed(() => branding.value.mosque_name || 'Masjid Ar-Ridlo');

const mainNavLinks = [
    { label: 'Beranda', href: '/', icon: Home },
    { label: 'Tentang Kami', href: '/tentang', icon: Info },
    { label: 'Jadwal Rutin', href: '/agenda-rutin', icon: CalendarClock },
    { label: 'Kegiatan', href: '/kegiatan', icon: Sparkles },
];

const periodLabel = computed(() => {
    if (effectivePeriodMode.value === 'off_season') return 'Periode';
    return activePeriod.value?.type_label || 'Periode';
});

const periodMenuLinks = computed(() => {
    if (effectivePeriodMode.value === 'ramadan') {
        return [
            {
                label: 'Ajukan Zakat / Donasi',
                desc: 'Form mandiri zakat fitrah, mal, fidyah, & infaq',
                href: '/ajukan-zakat',
                icon: HeartHandshake,
            },
            {
                label: 'Jadwal Takjil',
                desc: 'Kalender slot & daftar donatur takjil Ramadan',
                href: '/jadwal-takjil',
                icon: CalendarDays,
            },
            {
                label: 'Cek Status Zakat',
                desc: 'Pantau verifikasi dengan kode referensi & WA',
                href: '/cek-zakat',
                icon: Search,
            },
        ];
    }

    if (effectivePeriodMode.value === 'idul_adha') {
        return [
            {
                label: 'Info & Rekap Qurban',
                desc: 'Daftar hewan qurban, slot patungan, & status penyembelihan',
                href: '/info-qurban',
                icon: CalendarRange,
            },
        ];
    }

    return [];
});

const isActive = (href: string) => {
    if (href === '/') return currentUrl.value === '/';
    return currentUrl.value.startsWith(href);
};

const isPeriodActive = computed(() =>
    ['/ajukan-zakat', '/jadwal-takjil', '/cek-zakat', '/info-qurban', '/ajukan-qurban', '/cek-qurban'].some(
        (prefix) => currentUrl.value.startsWith(prefix),
    ),
);

const closePeriodMenu = () => {
    periodMenuOpen.value = false;
};

const handleDocumentClick = (event: MouseEvent) => {
    if (!periodMenuOpen.value) return;
    if (periodDropdownRef.value && !periodDropdownRef.value.contains(event.target as Node)) {
        periodMenuOpen.value = false;
    }
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        periodMenuOpen.value = false;
        mobileMenuOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <div class="bg-canvas-remas isolate flex min-h-screen flex-col overflow-x-clip text-[#1C1917]">
        <div class="remas-ambient-layer no-print" aria-hidden="true">
            <div class="remas-orb-emerald" />
            <div class="remas-orb-amber" />
        </div>
        <OfflineBanner />

        <header class="no-print sticky top-0 z-40 border-b border-[#E7E5E4]/80 bg-white/85 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <Link href="/" class="flex shrink-0 items-center gap-2.5">
                    <BrandLogo variant="remas" size="md" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-[#1C1917]">{{ orgName }}</p>
                        <p class="text-[11px] font-medium text-[#57534E]">{{ mosqueName }}</p>
                    </div>
                </Link>

                <!-- Desktop Navigation -->
                <nav class="hidden items-center gap-1 lg:flex">
                    <Link
                        v-for="item in mainNavLinks"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-xl px-3.5 py-2 text-sm font-semibold whitespace-nowrap transition"
                        :class="
                            isActive(item.href)
                                ? 'bg-[#ECFDF5] text-[#065F46]'
                                : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                        "
                    >
                        {{ item.label }}
                    </Link>

                    <!-- Dynamic Active Period Dropdown -->
                    <div ref="periodDropdownRef" class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold whitespace-nowrap transition"
                            :class="
                                isPeriodActive || periodMenuOpen
                                    ? 'bg-[#ECFDF5] text-[#065F46]'
                                    : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                            "
                            :aria-expanded="periodMenuOpen"
                            aria-haspopup="menu"
                            @click.stop="periodMenuOpen = !periodMenuOpen"
                        >
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="
                                    effectivePeriodMode === 'idul_adha'
                                        ? 'bg-[#059669]'
                                        : effectivePeriodMode === 'ramadan'
                                          ? 'bg-[#D97706]'
                                          : 'bg-[#78716C]'
                                "
                            />
                            <span>{{ periodLabel }}</span>
                            <ChevronDown
                                class="h-4 w-4 transition-transform duration-150"
                                :class="{ 'rotate-180': periodMenuOpen }"
                            />
                        </button>

                        <Transition
                            enter-active-class="transition duration-150 ease-out"
                            enter-from-class="translate-y-1 opacity-0"
                            enter-to-class="translate-y-0 opacity-100"
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="translate-y-0 opacity-100"
                            leave-to-class="translate-y-1 opacity-0"
                        >
                            <div
                                v-if="periodMenuOpen"
                                class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white p-2 shadow-lg"
                                role="menu"
                            >
                                <div class="mb-1 rounded-xl bg-[#FAFAF9] px-3 py-2">
                                    <p class="text-[10px] font-bold tracking-wider text-[#78716C] uppercase">
                                        Periode Aktif
                                    </p>
                                    <p class="text-xs font-extrabold text-[#1C1917]">
                                        {{ activePeriod?.name || 'Sedang di luar periode musiman' }}
                                    </p>
                                </div>

                                <template v-if="periodMenuLinks.length > 0">
                                    <Link
                                        v-for="sub in periodMenuLinks"
                                        :key="sub.href"
                                        :href="sub.href"
                                        class="flex items-start gap-3 rounded-xl px-3 py-2.5 transition"
                                        :class="
                                            isActive(sub.href)
                                                ? 'bg-[#ECFDF5] text-[#065F46]'
                                                : 'text-[#1C1917] hover:bg-[#F5F5F4]'
                                        "
                                        role="menuitem"
                                        @click="closePeriodMenu"
                                    >
                                        <component
                                            :is="sub.icon"
                                            class="mt-0.5 h-4 w-4 shrink-0 text-[#065F46]"
                                        />
                                        <div class="min-w-0">
                                            <p class="text-sm leading-snug font-bold">{{ sub.label }}</p>
                                            <p class="text-[11px] leading-snug text-[#57534E]">{{ sub.desc }}</p>
                                        </div>
                                    </Link>
                                </template>

                                <div v-else class="space-y-2 px-3 py-2.5 text-xs text-[#57534E]">
                                    <p>
                                        Layanan musiman akan tampil otomatis saat panitia mengaktifkan periode Ramadan atau Idul Adha.
                                    </p>
                                    <div class="flex gap-2">
                                        <Link
                                            href="/agenda-rutin"
                                            class="font-bold text-[#065F46] hover:underline"
                                            @click="closePeriodMenu"
                                        >
                                            Jadwal Rutin
                                        </Link>
                                        <span class="text-[#D6D3D1]">•</span>
                                        <Link
                                            href="/kegiatan"
                                            class="font-bold text-[#065F46] hover:underline"
                                            @click="closePeriodMenu"
                                        >
                                            Kegiatan Masjid
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </nav>

                <!-- Desktop Actions -->
                <div class="hidden shrink-0 items-center gap-2 lg:flex">
                    <Link
                        v-if="currentUser"
                        href="/dashboard"
                        class="btn-emerald inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-semibold transition"
                    >
                        Panel Pengurus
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

                <!-- Mobile / Tablet Actions -->
                <div class="flex items-center gap-2 lg:hidden">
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

            <!-- Mobile / Tablet Drawer -->
            <div v-if="mobileMenuOpen" class="border-t border-[#E7E5E4] bg-white px-4 py-3 lg:hidden">
                <nav class="flex flex-col gap-1">
                    <Link
                        v-for="item in mainNavLinks"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold"
                        :class="isActive(item.href) ? 'bg-[#ECFDF5] text-[#065F46]' : 'text-[#57534E]'"
                        @click="mobileMenuOpen = false"
                    >
                        <component :is="item.icon" class="h-4 w-4" />
                        {{ item.label }}
                    </Link>

                    <div class="mt-2 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-2">
                        <p class="px-2 pb-1 text-[10px] font-bold tracking-wider text-[#78716C] uppercase">
                            Periode Aktif: {{ activePeriod?.name || 'Di luar periode musiman' }}
                        </p>

                        <template v-if="periodMenuLinks.length > 0">
                            <Link
                                v-for="sub in periodMenuLinks"
                                :key="sub.href"
                                :href="sub.href"
                                class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm font-semibold"
                                :class="
                                    isActive(sub.href) ? 'bg-[#ECFDF5] text-[#065F46]' : 'text-[#1C1917]'
                                "
                                @click="mobileMenuOpen = false"
                            >
                                <component :is="sub.icon" class="h-4 w-4 text-[#065F46]" />
                                {{ sub.label }}
                            </Link>
                        </template>
                        <p v-else class="px-2 py-1.5 text-xs text-[#57534E]">
                            Belum ada layanan musiman aktif. Silakan cek Jadwal Rutin &amp; Kegiatan masjid.
                        </p>
                    </div>

                    <div class="my-1 border-t border-[#E7E5E4]" />
                    <Link
                        :href="currentUser ? '/dashboard' : '/login'"
                        class="btn-emerald flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                        @click="mobileMenuOpen = false"
                    >
                        <LogIn class="h-4 w-4" />
                        {{ currentUser ? 'Buka Panel Pengurus' : 'Masuk Pengurus' }}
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
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-5 text-xs text-[#57534E] sm:flex-row sm:px-6 lg:px-8"
            >
                <p class="font-medium">{{ orgName }} • Portal Layanan &amp; Informasi {{ mosqueName }}</p>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <Link href="/tentang" class="hover:text-[#065F46]">Tentang Kami</Link>
                    <Link href="/agenda-rutin" class="hover:text-[#065F46]">Jadwal Rutin</Link>
                    <Link href="/kegiatan" class="hover:text-[#065F46]">Kegiatan</Link>
                    <Link
                        v-if="effectivePeriodMode === 'ramadan'"
                        href="/cek-zakat"
                        class="hover:text-[#065F46]"
                    >
                        Cek Zakat
                    </Link>
                    <Link
                        v-if="effectivePeriodMode === 'idul_adha'"
                        href="/info-qurban"
                        class="hover:text-[#065F46]"
                    >
                        Info Qurban
                    </Link>
                </div>
            </div>
        </footer>

        <FlashToast />
    </div>
</template>