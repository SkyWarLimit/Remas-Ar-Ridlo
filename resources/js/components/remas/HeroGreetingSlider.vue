<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ChevronLeft,
    ChevronRight,
    HeartHandshake,
    Info,
    Sparkles,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    orgName: string;
    mosqueName: string;
    periodMode: 'ramadan' | 'idul_adha' | 'off_season';
    periodName?: string | null;
    zakatEnabled?: boolean;
    takjilEnabled?: boolean;
}>();

interface SlideAction {
    label: string;
    href: string;
    primary?: boolean;
    icon: any;
}

interface HeroSlide {
    key: string;
    badge: string;
    title: string;
    description: string;
    actions: SlideAction[];
}

const slides = computed<HeroSlide[]>(() => {
    const greetingSlide: HeroSlide = {
        key: 'greeting',
        badge: `Portal Resmi • ${props.mosqueName}`,
        title: "Assalamu'alaikum Warahmatullahi Wabarakatuh",
        description: `Selamat datang di pusat layanan dan informasi digital ${props.orgName}. Pantau rekap amanah secara transparan, jadwal kajian rutin, hingga agenda kegiatan jamaah dalam satu tempat.`,
        actions: [
            { label: 'Tentang Kami', href: '/tentang', primary: true, icon: Info },
            { label: 'Jadwal Rutin', href: '/agenda-rutin', icon: CalendarClock },
        ],
    };

    if (props.periodMode === 'idul_adha') {
        return [
            greetingSlide,
            {
                key: 'qurban',
                badge: props.periodName || 'Periode Idul Adha',
                title: 'Layanan Qurban Transparan & Terpantau',
                description:
                    'Lihat ketersediaan slot patungan sapi, daftar hewan qurban kambing/domba, serta pantau status penyembelihan hingga distribusi secara langsung.',
                actions: [
                    { label: 'Info & Rekap Qurban', href: '/info-qurban', primary: true, icon: CalendarRange },
                    { label: 'Daftar Qurban', href: '/ajukan-qurban', icon: ArrowRight },
                ],
            },
        ];
    }

    if (props.periodMode === 'ramadan') {
        const actions: SlideAction[] = [];
        if (props.zakatEnabled !== false) {
            actions.push({ label: 'Ajukan Zakat', href: '/ajukan-zakat', primary: true, icon: HeartHandshake });
        }
        if (props.takjilEnabled !== false) {
            actions.push({ label: 'Jadwal Takjil', href: '/jadwal-takjil', primary: actions.length === 0, icon: CalendarDays });
        }
        if (actions.length === 0) {
            actions.push({ label: 'Cek Status Zakat', href: '/cek-zakat', primary: true, icon: HeartHandshake });
        }

        return [
            greetingSlide,
            {
                key: 'ramadan',
                badge: props.periodName || 'Periode Ramadan',
                title: 'Layanan Zakat & Donasi Takjil Ramadan',
                description:
                    'Ajukan setoran zakat fitrah, mal, fidyah, maupun infaq dengan rincian terpisah beras & uang, atau pilih hari berbagi takjil untuk jamaah masjid.',
                actions,
            },
        ];
    }

    return [
        greetingSlide,
        {
            key: 'agenda',
            badge: 'Kegiatan Masjid',
            title: 'Agenda Kajian Rutin & Program Jamaah',
            description:
                'Ikuti jadwal pengajian rutin, daftar khotib Jumat, serta beragam kegiatan keagamaan dan sosial yang diselenggarakan bersama remaja masjid.',
            actions: [
                { label: 'Lihat Jadwal Rutin', href: '/agenda-rutin', primary: true, icon: CalendarClock },
                { label: 'Kegiatan Terbaru', href: '/kegiatan', icon: Sparkles },
            ],
        },
    ];
});

const activeIndex = ref(0);
const isPaused = ref(false);
let slideTimer: ReturnType<typeof setInterval> | null = null;

const currentSlide = computed(() => slides.value[activeIndex.value] ?? slides.value[0]);

const goTo = (index: number) => {
    const total = slides.value.length;
    if (total === 0) return;
    activeIndex.value = (index + total) % total;
};

const nextSlide = () => goTo(activeIndex.value + 1);
const prevSlide = () => goTo(activeIndex.value - 1);

const startAutoPlay = () => {
    if (slideTimer) clearInterval(slideTimer);
    if (typeof window === 'undefined') return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    slideTimer = setInterval(() => {
        if (!isPaused.value && !document.hidden) {
            nextSlide();
        }
    }, 6500);
};

onMounted(() => {
    startAutoPlay();
});

onBeforeUnmount(() => {
    if (slideTimer) {
        clearInterval(slideTimer);
        slideTimer = null;
    }
});
</script>

<template>
    <section
        class="bg-hero-remas relative overflow-hidden rounded-3xl px-6 py-8 text-white shadow-sm sm:px-10 sm:py-10"
        aria-roledescription="carousel"
        aria-label="Sapaan dan Informasi Layanan"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
        @focusin="isPaused = true"
        @focusout="isPaused = false"
    >
        <!-- Navigasi slide -->
        <div class="relative z-10 min-h-[210px] sm:min-h-[190px]">
            <Transition
                mode="out-in"
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-2 opacity-0"
            >
                <div :key="currentSlide.key" class="max-w-3xl space-y-4">
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-bold tracking-wide text-white/95 backdrop-blur-sm"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-[#FCD34D]" />
                        {{ currentSlide.badge }}
                    </span>

                    <h1 class="text-2xl leading-tight font-extrabold tracking-tight sm:text-4xl">
                        {{ currentSlide.title }}
                    </h1>

                    <p class="max-w-2xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                        {{ currentSlide.description }}
                    </p>

                    <div class="flex flex-wrap gap-2.5 pt-1">
                        <Link
                            v-for="action in currentSlide.actions"
                            :key="action.href"
                            :href="action.href"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl px-5 text-sm font-bold transition"
                            :class="
                                action.primary
                                    ? 'bg-white text-[#065F46] shadow-sm hover:bg-emerald-50'
                                    : 'border border-white/30 bg-white/10 text-white hover:bg-white/20'
                            "
                        >
                            <component :is="action.icon" class="h-4 w-4" />
                            {{ action.label }}
                        </Link>
                    </div>
                </div>
            </Transition>
        </div>

        <!-- Indikator dot & panah -->
        <div class="relative z-10 mt-6 flex items-center justify-between gap-4 border-t border-white/15 pt-4">
            <div class="flex items-center gap-2" role="tablist" aria-label="Pilih slide">
                <button
                    v-for="(slide, idx) in slides"
                    :key="slide.key"
                    type="button"
                    role="tab"
                    :aria-selected="activeIndex === idx"
                    :aria-label="`Tampilkan slide ${idx + 1}`"
                    class="h-2 rounded-full transition-all duration-300"
                    :class="activeIndex === idx ? 'w-8 bg-[#FCD34D]' : 'w-2 bg-white/40 hover:bg-white/70'"
                    @click="goTo(idx)"
                />
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                    aria-label="Slide sebelumnya"
                    @click="prevSlide"
                >
                    <ChevronLeft class="h-4 w-4" />
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                    aria-label="Slide berikutnya"
                    @click="nextSlide"
                >
                    <ChevronRight class="h-4 w-4" />
                </button>
            </div>
        </div>
    </section>
</template>