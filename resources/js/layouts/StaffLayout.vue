<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ExternalLink,
    FileText,
    HeartHandshake,
    History,
    Layers,
    LayoutDashboard,
    LogOut,
    Menu,
    Settings,
    Sparkles,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref, type Component } from 'vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';
import FlashToast from '@/components/remas/FlashToast.vue';
import OfflineBanner from '@/components/remas/OfflineBanner.vue';
import ThemeToggle from '@/components/remas/ThemeToggle.vue';
import { roleLabel } from '@/lib/format';

type PeriodMode = 'ramadan' | 'idul_adha' | 'off_season';

interface ActivePeriodSummary {
    id: number;
    name: string;
    type: string | null;
    type_label: string | null;
}

interface NavItem {
    label: string;
    shortLabel?: string;
    href: string;
    icon: Component;
    badge: number;
}

defineProps<{
    title?: string;
}>();

const page = usePage();
const moreDrawerOpen = ref(false);
const branding = computed(() => (page.props.branding as Record<string, string | null> | undefined) ?? {});

const user = computed(() => (page.props.auth as Record<string, any> | undefined)?.user ?? null);
const isAdmin = computed(() => user.value?.role === 'system_admin');
const canAccessQurban = computed(() => Boolean(page.props.canAccessQurban));
const canAccessArchive = computed(() => isAdmin.value || Boolean(page.props.canAccessArchive));
const activePeriod = computed(
    () => (page.props.activePeriod as ActivePeriodSummary | null | undefined) ?? null,
);
const periodMode = computed<PeriodMode>(() => {
    const mode = page.props.periodMode as PeriodMode | undefined;
    if (mode === 'ramadan' || mode === 'idul_adha' || mode === 'off_season') return mode;
    if (activePeriod.value?.type === 'ramadan') return 'ramadan';
    if (activePeriod.value?.type === 'idul_adha') return 'idul_adha';
    return 'off_season';
});
const navCounts = computed(() => (page.props.navCounts as Record<string, number> | undefined) ?? {});
const currentUrl = computed(() => page.url.split('?')[0]);

const showZakatTakjilActive = computed(() => periodMode.value === 'ramadan');
const showZakatTakjilArchive = computed(
    () => periodMode.value !== 'ramadan' && canAccessArchive.value,
);
const showQurbanActive = computed(() => periodMode.value === 'idul_adha' && canAccessQurban.value);
const showQurbanArchive = computed(
    () => periodMode.value !== 'idul_adha' && canAccessQurban.value && canAccessArchive.value,
);

const periodBadge = computed(() => {
    if (periodMode.value === 'ramadan') {
        return {
            label: activePeriod.value?.name || 'Ramadan Aktif',
            className: 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]',
        };
    }

    if (periodMode.value === 'idul_adha') {
        return {
            label: activePeriod.value?.name || 'Idul Adha Aktif',
            className: 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]',
        };
    }

    return {
        label: 'Di Luar Periode',
        className: 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]',
    };
});

const mainNav = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        { label: 'Dashboard', shortLabel: 'Beranda', href: '/dashboard', icon: LayoutDashboard, badge: 0 },
    ];

    if (showZakatTakjilActive.value) {
        items.push(
            { label: 'Zakat', href: '/zakat', icon: HeartHandshake, badge: navCounts.value.zakat_pending ?? 0 },
            { label: 'Takjil', href: '/takjil', icon: CalendarDays, badge: navCounts.value.takjil_pending ?? 0 },
        );
    }

    if (showQurbanActive.value) {
        items.push({ label: 'Qurban', href: '/qurban', icon: Layers, badge: 0 });
    }

    items.push(
        { label: 'Surat', href: '/surat', icon: FileText, badge: 0 },
        { label: 'Jadwal Rutin', shortLabel: 'Jadwal', href: '/jadwal-rutin', icon: CalendarClock, badge: 0 },
        { label: 'Event', href: '/event', icon: Sparkles, badge: 0 },
        { label: 'Laporan', href: '/laporan', icon: BarChart3, badge: 0 },
        { label: 'Periode', href: '/periode', icon: CalendarRange, badge: 0 },
    );

    return items;
});

const archiveNav = computed<NavItem[]>(() => {
    const items: NavItem[] = [];

    if (showZakatTakjilArchive.value) {
        items.push(
            { label: 'Zakat', href: '/zakat', icon: HeartHandshake, badge: 0 },
            { label: 'Takjil', href: '/takjil', icon: CalendarDays, badge: 0 },
        );
    }

    if (showQurbanArchive.value) {
        items.push({ label: 'Qurban', href: '/qurban', icon: Layers, badge: 0 });
    }

    return items;
});

const adminNav = [
    { label: 'Pengaturan', href: '/admin/pengaturan', icon: Settings },
    { label: 'Akun Staf', href: '/admin/pengguna', icon: Users },
    { label: 'Log Audit', href: '/admin/log-audit', icon: History },
];

const mobileBottomNav = computed<NavItem[]>(() => {
    if (periodMode.value === 'ramadan') {
        return [
            { label: 'Beranda', href: '/dashboard', icon: LayoutDashboard, badge: 0 },
            { label: 'Zakat', href: '/zakat', icon: HeartHandshake, badge: navCounts.value.zakat_pending ?? 0 },
            { label: 'Takjil', href: '/takjil', icon: CalendarDays, badge: navCounts.value.takjil_pending ?? 0 },
            { label: 'Surat', href: '/surat', icon: FileText, badge: 0 },
        ];
    }

    if (periodMode.value === 'idul_adha' && canAccessQurban.value) {
        return [
            { label: 'Beranda', href: '/dashboard', icon: LayoutDashboard, badge: 0 },
            { label: 'Qurban', href: '/qurban', icon: Layers, badge: 0 },
            { label: 'Surat', href: '/surat', icon: FileText, badge: 0 },
            { label: 'Laporan', href: '/laporan', icon: BarChart3, badge: 0 },
        ];
    }

    return [
        { label: 'Beranda', href: '/dashboard', icon: LayoutDashboard, badge: 0 },
        { label: 'Surat', href: '/surat', icon: FileText, badge: 0 },
        { label: 'Jadwal', href: '/jadwal-rutin', icon: CalendarClock, badge: 0 },
        { label: 'Event', href: '/event', icon: Sparkles, badge: 0 },
    ];
});

const drawerPrimaryNav = computed<NavItem[]>(() => {
    const bottomHrefs = new Set(mobileBottomNav.value.map((item) => item.href));
    return mainNav.value.filter((item) => !bottomHrefs.has(item.href));
});

const isActive = (href: string) => {
    if (href === '/dashboard') return currentUrl.value === '/dashboard';
    return currentUrl.value.startsWith(href);
};

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="bg-canvas-remas isolate flex min-h-screen overflow-x-clip text-[#1C1917]">
        <div class="remas-ambient-layer no-print" aria-hidden="true">
            <div class="remas-orb-emerald" />
            <div class="remas-orb-amber" />
        </div>
        <!-- Desktop Fixed Sidebar -->
        <aside class="no-print hidden w-60 shrink-0 flex-col border-r border-[#E7E5E4] bg-white lg:fixed lg:inset-y-0 lg:flex">
            <div class="flex h-16 items-center gap-2.5 border-b border-[#E7E5E4] px-5">
                <BrandLogo variant="remas" size="sm" rounded="lg" />
                <div class="min-w-0 leading-tight">
                    <p class="truncate text-sm font-bold text-[#1C1917]">{{ branding.organization_name || 'Remas Ar-Ridlo' }}</p>
                    <p class="text-[11px] font-medium text-[#57534E]">Panel Pengurus</p>
                </div>
            </div>

            <div class="border-b border-[#E7E5E4] px-4 py-2.5">
                <span
                    class="inline-flex w-full items-center justify-center truncate rounded-full border px-2.5 py-1 text-[11px] font-bold"
                    :class="periodBadge.className"
                    :title="periodBadge.label"
                >
                    <span class="truncate">{{ periodBadge.label }}</span>
                </span>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <Link
                    v-for="item in mainNav"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center justify-between rounded-xl border-l-[3px] border-transparent px-3 py-2.5 text-sm font-semibold transition"
                    :class="
                        isActive(item.href)
                            ? 'sidebar-item-active'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                >
                    <span class="flex items-center gap-2.5">
                        <component :is="item.icon" class="h-4 w-4" />
                        {{ item.label }}
                    </span>
                    <span
                        v-if="item.badge > 0"
                        class="rounded-full bg-[#FFFBEB] px-2 py-0.5 text-[11px] font-bold text-[#B45309] ring-1 ring-[#FDE68A] tabular-nums"
                    >
                        {{ item.badge }}
                    </span>
                </Link>

                <template v-if="archiveNav.length > 0">
                    <p class="px-3 pt-5 pb-1 text-[11px] font-bold tracking-wider text-[#78716C] uppercase">
                        Arsip Modul
                    </p>
                    <Link
                        v-for="item in archiveNav"
                        :key="`archive-${item.href}`"
                        :href="item.href"
                        class="flex items-center justify-between rounded-xl border-l-[3px] border-transparent px-3 py-2.5 text-sm font-semibold transition"
                        :class="
                            isActive(item.href)
                                ? 'sidebar-item-active'
                                : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                        "
                    >
                        <span class="flex items-center gap-2.5">
                            <component :is="item.icon" class="h-4 w-4" />
                            {{ item.label }}
                        </span>
                        <span class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2 py-0.5 text-[10px] font-bold text-[#78716C]">
                            Arsip
                        </span>
                    </Link>
                </template>

                <template v-if="isAdmin">
                    <p class="px-3 pt-5 pb-1 text-[11px] font-bold tracking-wider text-[#78716C] uppercase">
                        System Admin
                    </p>
                    <Link
                        v-for="item in adminNav"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-xl border-l-[3px] border-transparent px-3 py-2.5 text-sm font-semibold transition"
                        :class="
                            isActive(item.href)
                                ? 'sidebar-item-active'
                                : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                        "
                    >
                        <component :is="item.icon" class="h-4 w-4" />
                        {{ item.label }}
                    </Link>
                </template>
            </nav>

            <div class="border-t border-[#E7E5E4] p-3">
                <Link
                    href="/"
                    class="mb-2 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#065F46]"
                >
                    <ExternalLink class="h-3.5 w-3.5" />
                    Lihat Papan Publik
                </Link>
                <div class="rounded-xl bg-[#FAFAF9] p-3">
                    <p class="truncate text-sm font-semibold text-[#1C1917]">{{ user?.name }}</p>
                    <p class="mb-2 text-xs font-medium text-[#57534E]">{{ roleLabel(user?.role) }}</p>
                    <div class="flex items-center gap-2">
                        <Link
                            href="/settings/profile"
                            class="flex-1 rounded-lg border border-[#E7E5E4] bg-white px-2.5 py-1.5 text-center text-xs font-semibold text-[#57534E] hover:text-[#1C1917]"
                        >
                            Profil
                        </Link>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]"
                            @click="logout"
                        >
                            <LogOut class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-h-screen flex-1 flex-col lg:pl-60">
            <OfflineBanner />

            <header class="no-print sticky top-0 z-30 flex h-16 items-center justify-between border-b border-[#E7E5E4] bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <BrandLogo variant="remas" size="sm" rounded="lg" class="lg:hidden" />
                    <h1 class="truncate text-base font-bold text-[#1C1917] sm:text-lg">
                        {{ title ?? 'Panel Pengurus' }}
                    </h1>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <span
                        class="hidden max-w-[200px] truncate rounded-full border px-2.5 py-1 text-[11px] font-bold sm:inline-flex"
                        :class="periodBadge.className"
                        :title="periodBadge.label"
                    >
                        {{ periodBadge.label }}
                    </span>
                    <span
                        v-if="user?.role === 'pengawas'"
                        class="hidden rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2.5 py-1 text-xs font-semibold text-[#57534E] md:inline-flex"
                    >
                        Mode Baca (Pengawas)
                    </span>
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-semibold text-[#57534E] hover:text-[#065F46] lg:hidden"
                    >
                        <ExternalLink class="h-3.5 w-3.5" />
                        Publik
                    </Link>
                    <ThemeToggle />
                </div>
            </header>

            <main class="flex-1 px-4 pt-5 pb-24 sm:px-6 lg:px-8 lg:py-7">
                <div class="mx-auto max-w-6xl">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Mobile Bottom Navigation -->
        <nav class="no-print fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-[#E7E5E4] bg-white/95 backdrop-blur-md lg:hidden">
            <Link
                v-for="item in mobileBottomNav"
                :key="item.href"
                :href="item.href"
                class="relative flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-semibold"
                :class="isActive(item.href) ? 'text-[#065F46]' : 'text-[#57534E]'"
            >
                <component :is="item.icon" class="h-5 w-5" />
                <span>{{ item.label }}</span>
                <span
                    v-if="item.badge > 0"
                    class="absolute top-1.5 right-4 h-2 w-2 rounded-full bg-[#D97706]"
                />
            </Link>
            <button
                type="button"
                class="flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-semibold"
                :class="moreDrawerOpen ? 'text-[#065F46]' : 'text-[#57534E]'"
                @click="moreDrawerOpen = true"
            >
                <Menu class="h-5 w-5" />
                <span>Lainnya</span>
            </button>
        </nav>

        <!-- Mobile Slide-Over Drawer for Remaining Menus -->
        <div v-if="moreDrawerOpen" class="no-print fixed inset-0 z-50 lg:hidden">
            <div class="absolute inset-0 bg-black/30" @click="moreDrawerOpen = false" />
            <div class="absolute inset-x-0 bottom-0 max-h-[82vh] overflow-y-auto rounded-t-3xl bg-white p-5 shadow-xl">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-[#1C1917]">{{ user?.name }}</p>
                        <p class="text-xs text-[#57534E]">{{ roleLabel(user?.role) }}</p>
                        <span
                            class="mt-2 inline-flex max-w-full truncate rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                            :class="periodBadge.className"
                        >
                            {{ periodBadge.label }}
                        </span>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl p-1.5 text-[#57534E] hover:bg-[#F5F5F4]"
                        @click="moreDrawerOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div v-if="drawerPrimaryNav.length > 0" class="grid grid-cols-2 gap-2">
                    <Link
                        v-for="item in drawerPrimaryNav"
                        :key="`drawer-${item.href}`"
                        :href="item.href"
                        class="flex items-center gap-2 rounded-xl border border-[#E7E5E4] p-3 text-sm font-semibold text-[#1C1917]"
                        :class="isActive(item.href) ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]' : ''"
                        @click="moreDrawerOpen = false"
                    >
                        <component :is="item.icon" class="h-4 w-4 text-[#065F46]" />
                        {{ item.label }}
                    </Link>
                </div>

                <template v-if="archiveNav.length > 0">
                    <p class="mt-4 mb-2 text-[11px] font-bold tracking-wider text-[#78716C] uppercase">
                        Arsip Modul
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <Link
                            v-for="item in archiveNav"
                            :key="`drawer-archive-${item.href}`"
                            :href="item.href"
                            class="flex items-center justify-between gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm font-semibold text-[#1C1917]"
                            @click="moreDrawerOpen = false"
                        >
                            <span class="flex items-center gap-2">
                                <component :is="item.icon" class="h-4 w-4 text-[#57534E]" />
                                {{ item.label }}
                            </span>
                            <span class="rounded-full border border-[#E7E5E4] bg-white px-1.5 py-0.5 text-[10px] font-bold text-[#78716C]">
                                Arsip
                            </span>
                        </Link>
                    </div>
                </template>

                <template v-if="isAdmin">
                    <p class="mt-4 mb-2 text-[11px] font-bold tracking-wider text-[#78716C] uppercase">
                        System Admin
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <Link
                            v-for="item in adminNav"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2 rounded-xl border border-[#E7E5E4] p-3 text-sm font-semibold text-[#1C1917]"
                            @click="moreDrawerOpen = false"
                        >
                            <component :is="item.icon" class="h-4 w-4 text-[#065F46]" />
                            {{ item.label }}
                        </Link>
                    </div>
                </template>

                <div class="mt-4 flex gap-2 border-t border-[#E7E5E4] pt-4">
                    <Link
                        href="/settings/profile"
                        class="flex-1 rounded-xl border border-[#E7E5E4] py-2.5 text-center text-sm font-semibold text-[#1C1917]"
                        @click="moreDrawerOpen = false"
                    >
                        Profil Akun
                    </Link>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-2.5 text-sm font-semibold text-[#B91C1C]"
                        @click="logout"
                    >
                        <LogOut class="h-4 w-4" />
                        Keluar
                    </button>
                </div>
            </div>
        </div>

        <FlashToast />
    </div>
</template>