<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    Clock,
    Info,
    Layers,
    Plus,
    Sparkles,
    Truck,
    UserCheck,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import { handleSpotlightMove, useScrollReveal } from '@/composables/useSpotlightAndReveal';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    FIELD_DEFAULT_CLASS,
    FIELD_ERROR_CLASS,
    focusFirstFormError,
} from '@/lib/formErrorFocus';
import { formatDate, formatShortDate } from '@/lib/format';

interface TakjilEntry {
    id: number;
    donor_name: string;
    portion_count: number | null;
    status: string;
    status_label: string;
}

interface CalendarDay {
    ramadan_day: number;
    donation_date: string | null;
    donor_count: number;
    verified_count: number;
    pending_count: number;
    entries: TakjilEntry[];
}

const props = defineProps<{
    period: {
        id: number;
        name: string;
        start_date: string | null;
    } | null;
    calendar: {
        period: { id: number; name: string };
        days: CalendarDay[];
        generated_at: string;
    } | null;
    enabled: boolean;
    periodMode?: 'ramadan' | 'idul_adha' | 'off_season';
    periodActive?: boolean;
    activePeriodName?: string | null;
    orgProfile: {
        mosque_name?: string;
    };
}>();

const page = usePage();
const pageRootRef = ref<HTMLElement | null>(null);
const { observeAll } = useScrollReveal(pageRootRef);

const prefersReducedMotion = ref(false);

const effectivePeriodMode = computed<'ramadan' | 'idul_adha' | 'off_season'>(() => {
    if (props.periodMode) return props.periodMode;
    const globalMode = page.props.periodMode as 'ramadan' | 'idul_adha' | 'off_season' | undefined;
    if (globalMode === 'ramadan' || globalMode === 'idul_adha' || globalMode === 'off_season') {
        return globalMode;
    }
    return props.period ? 'ramadan' : 'off_season';
});

const isRamadanPeriod = computed(() => {
    if (props.periodActive === false) return false;
    return effectivePeriodMode.value === 'ramadan' && Boolean(props.period);
});

const displayActivePeriodName = computed(
    () => props.activePeriodName ?? (page.props.activePeriod as { name?: string } | null | undefined)?.name ?? null,
);

const selectedDayNumber = ref<number>(1);
const modalOpen = ref(false);
const formRef = ref<HTMLFormElement | null>(null);

const selectedDay = computed<CalendarDay | null>(() => {
    if (!props.calendar?.days?.length) return null;
    return (
        props.calendar.days.find((d) => d.ramadan_day === selectedDayNumber.value) ??
        props.calendar.days[0]
    );
});

watch(
    [isRamadanPeriod, () => Boolean(props.calendar)],
    async () => {
        await nextTick();
        observeAll();
    },
);

const form = useForm({
    period_id: props.period?.id ?? 0,
    ramadan_day: 1,
    donation_date: '' as string | null,
    donor_name: '',
    phone: '',
    address: '',
    portion_count: '' as number | string,
    menu_note: '',
    delivery_method: 'diantar_donatur' as 'diantar_donatur' | 'diambil_panitia',
});

const errorsMap = computed(() => form.errors as Record<string, string>);

const openModal = () => {
    if (!props.period || !selectedDay.value || !props.enabled) return;
    form.clearErrors();
    form.period_id = props.period.id;
    form.ramadan_day = selectedDay.value.ramadan_day;
    form.donation_date = selectedDay.value.donation_date ?? null;
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
};

const submit = () => {
    form.transform((data) => ({
        period_id: data.period_id,
        ramadan_day: data.ramadan_day,
        donation_date: data.donation_date || null,
        donor_name: data.donor_name.trim(),
        phone: data.phone.trim(),
        address: data.address.trim(),
        portion_count: data.portion_count === '' ? null : Number(data.portion_count),
        menu_note: data.menu_note.trim(),
        delivery_method: data.delivery_method,
    })).post('/jadwal-takjil', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('donor_name', 'phone', 'address', 'portion_count', 'menu_note');
            form.delivery_method = 'diantar_donatur';
            closeModal();
        },
        onError: (errors) => {
            void focusFirstFormError(formRef.value, errors);
        },
    });
};

const dayCellClass = (day: CalendarDay): string => {
    const isSelected = day.ramadan_day === selectedDayNumber.value;
    const ring = isSelected ? 'ring-2 ring-[#D97706] ring-offset-2 shadow-sm' : '';

    if (day.donor_count >= 2) {
        return `bg-gradient-to-br from-[#065F46] to-[#047857] text-white border-[#065F46] ${ring}`;
    }
    if (day.donor_count === 1) {
        return `bg-gradient-to-br from-[#ECFDF5] to-white text-[#065F46] border-[#A7F3D0] ${ring}`;
    }
    return `bg-white border-dashed border-[#D6D3D1] text-[#1C1917] hover:border-[#065F46]/50 ${ring}`;
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && modalOpen.value) {
        closeModal();
    }
};

onMounted(() => {
    if (typeof window !== 'undefined') {
        prefersReducedMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <PublicLayout>
        <Head title="Jadwal Donatur Takjil — Remas Ar-Ridlo" />

        <div ref="pageRootRef" class="space-y-6">
            <div class="remas-enter flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917]">
                        Jadwal Donatur Takjil
                    </h1>
                    <p v-if="isRamadanPeriod" class="mt-1 text-sm text-[#57534E]">
                        {{ period?.name ?? 'Ramadan' }} • Satu tanggal dapat diisi lebih dari satu donatur buka puasa.
                    </p>
                    <p v-else class="mt-1 text-sm text-[#57534E]">
                        Layanan musiman khusus bulan Ramadan.
                    </p>
                </div>
                <span
                    v-if="isRamadanPeriod && !enabled"
                    class="w-fit rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-3 py-1 text-xs font-semibold text-[#B45309]"
                >
                    Pendaftaran mandiri sedang ditutup
                </span>
            </div>

            <div
                v-if="!isRamadanPeriod"
                class="scroll-reveal spotlight-card rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center"
                @mousemove="handleSpotlightMove"
            >
                <Layers v-if="effectivePeriodMode === 'idul_adha'" class="mx-auto mb-3 h-9 w-9 text-[#D97706]" />
                <CalendarClock v-else class="mx-auto mb-3 h-9 w-9 text-[#065F46]" />
                <h2 class="text-base font-bold text-[#1C1917]">Jadwal Takjil Sedang Tidak Aktif</h2>
                <p v-if="effectivePeriodMode === 'idul_adha'" class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini periode aktif adalah <strong>{{ displayActivePeriodName || 'Idul Adha' }}</strong>.
                    Pendaftaran takjil hanya dibuka saat Ramadan — silakan cek info Qurban atau agenda masjid.
                </p>
                <p v-else class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini belum ada periode Ramadan yang aktif. Silakan cek <strong>Jadwal Rutin</strong> dan <strong>Event</strong>
                    {{ orgProfile.mosque_name ? `Masjid ${orgProfile.mosque_name}` : 'Masjid Ar-Ridlo' }}.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                    <Link
                        v-if="effectivePeriodMode === 'idul_adha'"
                        href="/info-qurban"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold"
                    >
                        <Layers class="h-4 w-4" />
                        Lihat Info Qurban
                    </Link>
                    <Link
                        href="/agenda-rutin"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-semibold text-[#065F46] hover:bg-[#D1FAE5]"
                    >
                        <CalendarClock class="h-4 w-4" />
                        Jadwal Rutin
                    </Link>
                    <Link
                        href="/kegiatan"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        <Sparkles class="h-4 w-4 text-[#D97706]" />
                        Event Masjid
                    </Link>
                </div>
            </div>

            <div
                v-else-if="!calendar"
                class="scroll-reveal spotlight-card rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center"
                @mousemove="handleSpotlightMove"
            >
                <CalendarDays class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                <p class="text-sm font-semibold text-[#57534E]">Belum ada periode Ramadan aktif untuk jadwal takjil.</p>
            </div>

            <div v-else class="grid items-start gap-6 lg:grid-cols-12">
                <!-- Left: 30-Day Grid -->
                <div class="scroll-reveal space-y-4 lg:col-span-8">
                    <div
                        class="spotlight-card flex flex-wrap items-center gap-4 rounded-2xl border border-[#E7E5E4] bg-white px-4 py-3 text-xs font-semibold text-[#57534E]"
                        @mousemove="handleSpotlightMove"
                    >
                        <span class="inline-flex items-center gap-2">
                            <span class="h-3.5 w-3.5 rounded border border-dashed border-[#A8A29E] bg-white" />
                            Kosong
                        </span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-3.5 w-3.5 rounded border border-[#A7F3D0] bg-[#ECFDF5]" />
                            Terisi (1 Donatur)
                        </span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-3.5 w-3.5 rounded bg-[#065F46]" />
                            2+ Donatur
                        </span>
                    </div>

                    <div class="grid grid-cols-5 gap-2 sm:grid-cols-6 sm:gap-3">
                        <button
                            v-for="day in calendar.days"
                            :key="day.ramadan_day"
                            type="button"
                            class="spotlight-card relative flex min-h-[76px] flex-col items-start justify-between rounded-2xl border p-2.5 text-left transition duration-200 hover:-translate-y-0.5 hover:shadow-sm active:scale-[0.98] sm:min-h-[88px] sm:p-3"
                            :class="dayCellClass(day)"
                            @mousemove="handleSpotlightMove"
                            @click="selectedDayNumber = day.ramadan_day"
                        >
                            <div class="relative z-[2] flex w-full items-start justify-between gap-1">
                                <span class="text-xs font-extrabold tabular-nums sm:text-sm">
                                    H{{ day.ramadan_day }}
                                </span>
                                <span
                                    v-if="day.donor_count >= 2"
                                    class="rounded-full bg-[#F59E0B] px-1.5 py-0.5 text-[10px] font-extrabold text-white tabular-nums shadow-xs"
                                >
                                    {{ day.donor_count }}x
                                </span>
                                <span
                                    v-else-if="day.donor_count === 1"
                                    class="remas-live-dot h-2 w-2 rounded-full"
                                    :class="day.verified_count > 0 ? 'bg-[#059669]' : 'bg-[#D97706]'"
                                />
                            </div>
                            <span
                                class="relative z-[2] text-[10px] font-medium tabular-nums sm:text-[11px]"
                                :class="day.donor_count >= 2 ? 'text-emerald-100' : 'text-[#78716C]'"
                            >
                                {{ day.donation_date ? formatShortDate(day.donation_date) : `Hari ${day.ramadan_day}` }}
                            </span>
                        </button>
                    </div>

                    <p class="flex items-center gap-1.5 text-xs text-[#78716C]">
                        <Info class="h-3.5 w-3.5 shrink-0" />
                        Nomor WhatsApp, alamat, catatan menu, dan metode pengantaran hanya terlihat oleh panitia.
                    </p>
                </div>

                <!-- Right: Selected Day Detail (Tanpa menu_note / PII) -->
                <aside
                    v-if="selectedDay"
                    class="scroll-reveal spotlight-card rounded-2xl border border-[#E7E5E4] bg-white p-5 lg:sticky lg:top-24 lg:col-span-4"
                    @mousemove="handleSpotlightMove"
                >
                    <Transition
                        mode="out-in"
                        :enter-active-class="prefersReducedMotion ? '' : 'transition duration-200 ease-out'"
                        :enter-from-class="prefersReducedMotion ? '' : 'translate-y-1.5 opacity-0'"
                        enter-to-class="translate-y-0 opacity-100"
                        :leave-active-class="prefersReducedMotion ? '' : 'transition duration-150 ease-in'"
                        leave-from-class="translate-y-0 opacity-100"
                        :leave-to-class="prefersReducedMotion ? '' : '-translate-y-1.5 opacity-0'"
                    >
                        <div :key="selectedDay.ramadan_day" class="relative z-[2]">
                            <div class="border-b border-[#E7E5E4] pb-4">
                                <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">
                                    Detail Slot Terpilih
                                </p>
                                <h2 class="mt-0.5 text-xl font-extrabold text-[#1C1917]">
                                    Hari ke-{{ selectedDay.ramadan_day }} Ramadan
                                </h2>
                                <p v-if="selectedDay.donation_date" class="text-xs font-medium text-[#57534E] tabular-nums">
                                    {{ formatDate(selectedDay.donation_date) }}
                                </p>
                                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold tabular-nums">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#ECFDF5] px-2.5 py-0.5 text-[#065F46]">
                                        <CheckCircle2 class="h-3.5 w-3.5" />
                                        {{ selectedDay.verified_count }} Terverifikasi
                                    </span>
                                    <span
                                        v-if="selectedDay.pending_count > 0"
                                        class="inline-flex items-center gap-1 rounded-full bg-[#FFFBEB] px-2.5 py-0.5 text-[#B45309]"
                                    >
                                        <Clock class="h-3.5 w-3.5" />
                                        {{ selectedDay.pending_count }} Menunggu
                                    </span>
                                </div>
                            </div>

                            <div class="my-4 space-y-2.5">
                                <div
                                    v-if="selectedDay.entries.length === 0"
                                    class="rounded-xl border border-dashed border-[#D6D3D1] bg-[#FAFAF9] p-5 text-center"
                                >
                                    <p class="text-sm font-semibold text-[#57534E]">Belum ada donatur pada tanggal ini.</p>
                                    <p class="mt-0.5 text-xs text-[#78716C]">Jadilah yang pertama berbagi takjil.</p>
                                </div>

                                <div
                                    v-for="entry in selectedDay.entries"
                                    :key="entry.id"
                                    class="spotlight-card space-y-1.5 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 transition duration-200 hover:-translate-y-0.5"
                                    @mousemove="handleSpotlightMove"
                                >
                                    <div class="relative z-[2] flex items-start justify-between gap-2">
                                        <p class="text-sm font-bold text-[#1C1917]">{{ entry.donor_name }}</p>
                                        <StatusBadge :value="entry.status" :label="entry.status_label" />
                                    </div>
                                    <p v-if="entry.portion_count" class="relative z-[2] text-xs font-semibold text-[#065F46] tabular-nums">
                                        {{ entry.portion_count }} porsi
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="btn-emerald flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="!enabled"
                                @click="openModal"
                            >
                                <Plus class="h-4 w-4" />
                                Daftar Donatur Tanggal Ini
                            </button>
                        </div>
                    </Transition>
                </aside>
            </div>
        </div>

        <!-- Self-Service Registration Modal -->
        <Transition
            :enter-active-class="prefersReducedMotion ? '' : 'transition duration-200 ease-out'"
            :enter-from-class="prefersReducedMotion ? '' : 'opacity-0'"
            enter-to-class="opacity-100"
            :leave-active-class="prefersReducedMotion ? '' : 'transition duration-150 ease-in'"
            leave-from-class="opacity-100"
            :leave-to-class="prefersReducedMotion ? '' : 'opacity-0'"
        >
            <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-[1px]" @click="closeModal" />
                <div
                    class="remas-enter relative z-10 max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-5 shadow-xl sm:rounded-2xl sm:p-6"
                >
                    <div class="mb-4 flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-[#065F46] uppercase">Daftar Takjil Mandiri</p>
                            <h3 class="text-lg font-extrabold text-[#1C1917]">
                                Hari ke-{{ form.ramadan_day }} Ramadan
                            </h3>
                        </div>
                        <button
                            type="button"
                            class="rounded-xl p-1.5 text-[#57534E] hover:bg-[#F5F5F4]"
                            aria-label="Tutup modal"
                            @click="closeModal"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <form ref="formRef" class="space-y-4" novalidate @submit.prevent="submit">
                        <div
                            v-if="errorsMap.form"
                            data-error-key="form"
                            data-field-error
                            class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs font-medium text-[#B91C1C]"
                        >
                            {{ errorsMap.form }}
                        </div>

                        <div data-error-wrapper>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="donor_name">
                                Nama Donatur / Keluarga <span class="text-[#DC2626]">*</span>
                            </label>
                            <input
                                id="donor_name"
                                v-model="form.donor_name"
                                data-error-key="donor_name"
                                :aria-invalid="Boolean(form.errors.donor_name)"
                                type="text"
                                required
                                placeholder="Contoh: Kel. H. Ahmad atau Hamba Allah"
                                :class="[
                                    'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm outline-none',
                                    form.errors.donor_name ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.donor_name" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.donor_name }}
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div data-error-wrapper>
                                <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="takjil_phone">
                                    No. WhatsApp <span class="text-[#DC2626]">*</span>
                                </label>
                                <input
                                    id="takjil_phone"
                                    v-model="form.phone"
                                    data-error-key="phone"
                                    :aria-invalid="Boolean(form.errors.phone)"
                                    type="tel"
                                    required
                                    placeholder="081234567890"
                                    :class="[
                                        'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm tabular-nums outline-none',
                                        form.errors.phone ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                    ]"
                                />
                                <p v-if="form.errors.phone" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ form.errors.phone }}
                                </p>
                            </div>

                            <div data-error-wrapper>
                                <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="portion_count">
                                    Perkiraan Porsi <span class="text-[#DC2626]">*</span>
                                </label>
                                <input
                                    id="portion_count"
                                    v-model="form.portion_count"
                                    data-error-key="portion_count"
                                    :aria-invalid="Boolean(form.errors.portion_count)"
                                    type="number"
                                    min="1"
                                    required
                                    placeholder="Contoh: 50"
                                    :class="[
                                        'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm tabular-nums outline-none',
                                        form.errors.portion_count ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                    ]"
                                />
                                <p v-if="form.errors.portion_count" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ form.errors.portion_count }}
                                </p>
                            </div>
                        </div>

                        <div data-error-wrapper>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="takjil_address">
                                Alamat Lengkap <span class="text-[#DC2626]">*</span>
                            </label>
                            <textarea
                                id="takjil_address"
                                v-model="form.address"
                                data-error-key="address"
                                :aria-invalid="Boolean(form.errors.address)"
                                rows="2"
                                required
                                placeholder="Contoh: Jl. Kenanga No. 8, RT 02/05"
                                :class="[
                                    'w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm outline-none',
                                    form.errors.address ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.address" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.address }}
                            </p>
                            <p class="mt-1 text-[11px] text-[#78716C]">Hanya untuk koordinasi panitia, tidak ditampilkan ke publik.</p>
                        </div>

                        <div data-error-wrapper>
                            <p class="mb-1.5 text-xs font-bold text-[#1C1917]">
                                Metode Penyerahan Takjil <span class="text-[#DC2626]">*</span>
                            </p>
                            <div
                                data-error-key="delivery_method"
                                :aria-invalid="Boolean(form.errors.delivery_method)"
                                tabindex="-1"
                                class="grid grid-cols-2 gap-2 rounded-xl outline-none"
                                :class="
                                    form.errors.delivery_method
                                        ? 'border border-[#DC2626] p-1 ring-2 ring-[#DC2626]/20'
                                        : ''
                                "
                            >
                                <button
                                    type="button"
                                    class="flex min-h-11 items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition"
                                    :class="
                                        form.delivery_method === 'diantar_donatur'
                                            ? 'border-[#065F46] bg-[#ECFDF5] text-[#065F46]'
                                            : 'border-[#E7E5E4] bg-white text-[#57534E] hover:bg-[#FAFAF9]'
                                    "
                                    @click="form.delivery_method = 'diantar_donatur'"
                                >
                                    <UserCheck class="h-4 w-4 shrink-0" />
                                    Diantar Donatur
                                </button>
                                <button
                                    type="button"
                                    class="flex min-h-11 items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition"
                                    :class="
                                        form.delivery_method === 'diambil_panitia'
                                            ? 'border-[#D97706] bg-[#FFFBEB] text-[#B45309]'
                                            : 'border-[#E7E5E4] bg-white text-[#57534E] hover:bg-[#FAFAF9]'
                                    "
                                    @click="form.delivery_method = 'diambil_panitia'"
                                >
                                    <Truck class="h-4 w-4 shrink-0" />
                                    Diambil Panitia
                                </button>
                            </div>
                            <p v-if="form.errors.delivery_method" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.delivery_method }}
                            </p>
                        </div>

                        <div data-error-wrapper>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="menu_note">
                                Catatan Menu <span class="text-[#DC2626]">*</span>
                            </label>
                            <textarea
                                id="menu_note"
                                v-model="form.menu_note"
                                data-error-key="menu_note"
                                :aria-invalid="Boolean(form.errors.menu_note)"
                                rows="2"
                                required
                                placeholder="Contoh: Kolak, kurma, dan air mineral"
                                :class="[
                                    'w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm outline-none',
                                    form.errors.menu_note ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.menu_note" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.menu_note }}
                            </p>
                            <p class="mt-1 text-[11px] text-[#78716C]">
                                Catatan menu bersifat internal dan <strong>hanya ditampilkan ke panitia/pengurus</strong>.
                            </p>
                        </div>

                        <p class="text-[11px] text-[#78716C]">
                            Pendaftaran akan berstatus <strong>Menunggu</strong> hingga dikonfirmasi panitia {{ orgProfile.mosque_name ? `Remas ${orgProfile.mosque_name}` : 'Remas Ar-Ridlo' }}.
                        </p>

                        <div class="flex gap-2 pt-1">
                            <button
                                type="button"
                                class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E] hover:bg-[#F5F5F4]"
                                @click="closeModal"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="btn-emerald min-h-11 flex-1 rounded-xl text-sm font-bold disabled:opacity-60"
                                :disabled="form.processing"
                            >
                                {{ form.processing ? 'Mengirim...' : 'Kirim Pendaftaran' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </PublicLayout>
</template>