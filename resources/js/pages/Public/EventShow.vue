<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    Check,
    Clock,
    Copy,
    Layers,
    MapPin,
    MessageCircle,
    Sparkles,
    User,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { eventCategoryLabel, formatDate } from '@/lib/format';

interface EventSessionItem {
    id: number;
    title: string;
    session_date: string | null;
    start_time: string | null;
    end_time: string | null;
    location: string | null;
    speaker_name: string | null;
    description: string | null;
}

const props = defineProps<{
    event: {
        title: string;
        slug: string;
        event_category: string;
        description: string | null;
        start_date: string | null;
        end_date: string | null;
        location: string | null;
        poster_path: string | null;
        status: string;
        period_name: string | null;
        sessions: EventSessionItem[];
    };
}>();

const copied = ref(false);
const posterZoomOpen = ref(false);

const copyLink = async () => {
    const url = window.location.href;
    try {
        await navigator.clipboard.writeText(url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        // fallback jika browser memblokir clipboard API
        window.prompt('Salin tautan event ini:', url);
    }
};

const shareWhatsApp = () => {
    const dateText = props.event.start_date ? formatDate(props.event.start_date) : '';
    const message = `${props.event.title}${dateText ? `\nTanggal: ${dateText}` : ''}${
        props.event.location ? `\nLokasi: ${props.event.location}` : ''
    }\n\nInfo lengkap: ${window.location.href}`;
    window.open(`https://wa.me/?text=${encodeURIComponent(message)}`, '_blank', 'noopener,noreferrer');
};
</script>

<template>
    <PublicLayout>
        <Head :title="`${event.title} — Remas Ar-Ridlo`" />

        <div class="mx-auto max-w-4xl space-y-6">
            <Link
                href="/kegiatan"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
            >
                <ArrowLeft class="h-4 w-4" />
                Kembali ke Daftar Event
            </Link>

            <article class="overflow-hidden rounded-3xl border border-[#E7E5E4] bg-white shadow-sm">
                <!-- Poster / Banner -->
                <div class="relative h-56 bg-[#ECFDF5] sm:h-72">
                    <button
                        v-if="event.poster_path"
                        type="button"
                        class="h-full w-full cursor-zoom-in"
                        @click="posterZoomOpen = true"
                    >
                        <img
                            :src="`/storage/${event.poster_path}`"
                            :alt="event.title"
                            class="h-full w-full object-cover"
                        />
                    </button>
                    <div v-else class="bg-hero-remas flex h-full w-full items-center justify-center text-white/80">
                        <Sparkles class="h-14 w-14" />
                    </div>
                </div>

                <!-- Header Content -->
                <div class="space-y-5 p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-3 py-0.5 text-xs font-bold text-[#B45309]">
                            {{ eventCategoryLabel(event.event_category) }}
                        </span>
                        <span
                            v-if="event.period_name"
                            class="rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-0.5 text-xs font-bold text-[#065F46]"
                        >
                            {{ event.period_name }}
                        </span>
                        <StatusBadge :value="event.status" />
                    </div>

                    <h1 class="text-2xl leading-tight font-extrabold tracking-tight text-[#1C1917] sm:text-3xl">
                        {{ event.title }}
                    </h1>

                    <div class="flex flex-wrap gap-x-6 gap-y-2 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-4 text-sm text-[#57534E]">
                        <p class="flex items-center gap-2 font-semibold text-[#1C1917] tabular-nums">
                            <CalendarDays class="h-4 w-4 shrink-0 text-[#065F46]" />
                            {{ formatDate(event.start_date) }}
                            <template v-if="event.end_date"> – {{ formatDate(event.end_date) }}</template>
                        </p>
                        <p v-if="event.location" class="flex items-center gap-2">
                            <MapPin class="h-4 w-4 shrink-0 text-[#065F46]" />
                            <span>{{ event.location }}</span>
                        </p>
                    </div>

                    <p
                        v-if="event.description"
                        class="whitespace-pre-line text-sm leading-relaxed text-[#57534E] sm:text-base"
                    >
                        {{ event.description }}
                    </p>

                    <!-- Share Buttons -->
                    <div class="flex flex-wrap gap-2.5 border-t border-[#E7E5E4] pt-5">
                        <button
                            type="button"
                            class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold"
                            @click="shareWhatsApp"
                        >
                            <MessageCircle class="h-4 w-4" />
                            Bagikan ke WhatsApp
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                            @click="copyLink"
                        >
                            <Check v-if="copied" class="h-4 w-4 text-[#059669]" />
                            <Copy v-else class="h-4 w-4" />
                            {{ copied ? 'Tautan Disalin!' : 'Salin Tautan' }}
                        </button>
                    </div>
                </div>
            </article>

            <!-- Rundown / Sessions -->
            <section v-if="event.sessions.length > 0" class="rounded-3xl border border-[#E7E5E4] bg-white p-6 sm:p-8">
                <div class="mb-5 flex items-center gap-2">
                    <Layers class="h-5 w-5 text-[#D97706]" />
                    <h2 class="text-lg font-extrabold text-[#1C1917]">
                        Rangkaian Acara / Rundown ({{ event.sessions.length }} Sesi)
                    </h2>
                </div>

                <ol class="space-y-3">
                    <li
                        v-for="(session, idx) in event.sessions"
                        :key="session.id"
                        class="flex gap-4 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                    >
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-xs font-extrabold text-[#065F46] tabular-nums"
                        >
                            {{ idx + 1 }}
                        </span>
                        <div class="min-w-0 flex-1 space-y-1">
                            <h3 class="text-sm font-extrabold text-[#1C1917] sm:text-base">
                                {{ session.title }}
                            </h3>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-[#57534E]">
                                <span v-if="session.session_date" class="inline-flex items-center gap-1 tabular-nums">
                                    <CalendarDays class="h-3.5 w-3.5 text-[#065F46]" />
                                    {{ formatDate(session.session_date) }}
                                </span>
                                <span
                                    v-if="session.start_time || session.end_time"
                                    class="inline-flex items-center gap-1 tabular-nums"
                                >
                                    <Clock class="h-3.5 w-3.5 text-[#065F46]" />
                                    <template v-if="session.start_time">{{ session.start_time.slice(0, 5) }}</template>
                                    <template v-if="session.end_time"> – {{ session.end_time.slice(0, 5) }}</template>
                                    WIB
                                </span>
                                <span v-if="session.speaker_name" class="inline-flex items-center gap-1">
                                    <User class="h-3.5 w-3.5 text-[#065F46]" />
                                    {{ session.speaker_name }}
                                </span>
                                <span v-if="session.location" class="inline-flex items-center gap-1">
                                    <MapPin class="h-3.5 w-3.5 text-[#78716C]" />
                                    {{ session.location }}
                                </span>
                            </div>
                            <p v-if="session.description" class="pt-1 text-xs leading-relaxed text-[#57534E]">
                                {{ session.description }}
                            </p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>

        <!-- Zoom Poster -->
        <div v-if="posterZoomOpen && event.poster_path" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/80" @click="posterZoomOpen = false" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-auto rounded-2xl border border-[#E7E5E4] bg-white p-3 shadow-xl">
                <div class="mb-2 flex items-center justify-between">
                    <p class="truncate text-xs font-bold text-[#1C1917]">{{ event.title }}</p>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="posterZoomOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <img :src="`/storage/${event.poster_path}`" :alt="event.title" class="w-full rounded-xl object-contain" />
            </div>
        </div>
    </PublicLayout>
</template>