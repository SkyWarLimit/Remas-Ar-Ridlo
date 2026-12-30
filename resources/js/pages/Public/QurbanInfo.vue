<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Calendar,
    CalendarClock,
    HeartHandshake,
    Info,
    Layers,
    MapPin,
    Phone,
    Search,
    Sparkles,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    formatDate,
    qurbanAnimalStatusClass,
} from '@/lib/format';

interface QurbanPublicParticipant {
    display_name: string;
    display_on_behalf_of: string | null;
    display_address: string | null;
    share_count: number;
}

interface QurbanPublicAnimal {
    id: number;
    animal_code: string;
    animal_type: 'sapi' | 'kambing' | 'domba';
    animal_type_label: string;
    variant_name?: string | null;
    label: string | null;
    max_shares: number;
    shares_used: number;
    slaughter_date: string | null;
    status: string;
    status_label: string;
    participants: QurbanPublicParticipant[];
}

interface IncompleteCowItem {
    id?: number;
    animal_code: string;
    variant_name?: string | null;
    label?: string | null;
    max_shares: number;
    shares_used: number;
    remaining_slots?: number;
}

interface IncompleteCowsPayload {
    items?: IncompleteCowItem[];
    count?: number;
    total_remaining_slots?: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedAnimals {
    data: QurbanPublicAnimal[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

interface QurbanSummary {
    total_animals: number;
    total_slots_capacity: number;
    total_slots_filled: number;
    total_participants: number;
    slaughtered_count: number;
    distributed_count: number;
    by_type: Record<string, { label: string; count: number; slots_capacity: number; slots_filled: number }>;
    by_status: Record<string, { label: string; count: number }>;
}

const props = defineProps<{
    period: {
        id: number;
        name: string;
        is_active: boolean;
        start_date: string | null;
        end_date: string | null;
    } | null;
    periodMode?: 'ramadan' | 'idul_adha' | 'off_season';
    periodActive?: boolean;
    activePeriodName?: string | null;
    boardEnabled: boolean;
    showList: boolean;
    qurbanEnabled?: boolean;
    summary: QurbanSummary | null;
    animals: PaginatedAnimals | null;
    incompleteCows?: IncompleteCowsPayload | IncompleteCowItem[] | null;
    filters: {
        animal_type: string;
        status: string;
    };
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        address?: string;
        whatsapp_committee?: string;
    };
}>();

const page = usePage();

const effectivePeriodMode = computed<'ramadan' | 'idul_adha' | 'off_season'>(() => {
    if (props.periodMode) return props.periodMode;
    const globalMode = page.props.periodMode as 'ramadan' | 'idul_adha' | 'off_season' | undefined;
    if (globalMode === 'ramadan' || globalMode === 'idul_adha' || globalMode === 'off_season') {
        return globalMode;
    }
    return props.period?.is_active ? 'idul_adha' : 'off_season';
});

const isIdulAdhaActive = computed(() => {
    if (props.periodActive === false) return false;
    return effectivePeriodMode.value === 'idul_adha' && Boolean(props.period);
});

const canRegisterOnline = computed(() => isIdulAdhaActive.value && props.qurbanEnabled !== false);

const displayActivePeriodName = computed(
    () => props.activePeriodName ?? (page.props.activePeriod as { name?: string } | null | undefined)?.name ?? null,
);

const incompleteCowList = computed<IncompleteCowItem[]>(() => {
    const raw = props.incompleteCows;
    if (!raw) return [];
    if (Array.isArray(raw)) return raw;
    return Array.isArray(raw.items) ? raw.items : [];
});

const remainingSlotsOf = (cow: IncompleteCowItem): number => {
    if (typeof cow.remaining_slots === 'number') {
        return Math.max(0, cow.remaining_slots);
    }
    return Math.max(0, cow.max_shares - cow.shares_used);
};

const incompleteCowTotalSlots = computed(() => {
    const raw = props.incompleteCows;
    if (raw && !Array.isArray(raw) && typeof raw.total_remaining_slots === 'number') {
        return raw.total_remaining_slots;
    }
    return incompleteCowList.value.reduce((sum, cow) => sum + remainingSlotsOf(cow), 0);
});

const animalTypeFilter = ref(props.filters.animal_type || '');
const statusFilter = ref(props.filters.status || '');

const applyFilters = () => {
    router.get(
        '/info-qurban',
        {
            animal_type: animalTypeFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    animalTypeFilter.value = '';
    statusFilter.value = '';
    applyFilters();
};

const progressPercent = (used: number, max: number): number => {
    if (max <= 0) return 0;
    return Math.min(100, Math.round((used / max) * 100));
};

const typeCards = computed(() => {
    if (!props.summary) return [];
    return ['sapi', 'kambing', 'domba']
        .filter((key) => props.summary?.by_type[key])
        .map((key) => ({ key, ...props.summary!.by_type[key] }));
});

const statusBadges = computed(() => {
    if (!props.summary) return [];
    return ['registered', 'paid', 'slaughtered', 'distributed']
        .filter((key) => props.summary?.by_status[key])
        .map((key) => ({ key, ...props.summary!.by_status[key] }));
});

const buildWaUrl = (customText?: string): string | null => {
    const raw = String(props.orgProfile.whatsapp_committee ?? '');
    let digits = raw.replace(/\D+/g, '');
    if (!digits) return null;
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (digits.startsWith('8')) digits = '62' + digits;
    const mosque = props.orgProfile.mosque_name || 'Masjid Ar-Ridlo';
    const text =
        customText ||
        `Assalamu'alaikum Panitia Qurban ${mosque}. Saya ingin menanyakan informasi pendaftaran hewan qurban.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
};

const waUrl = computed(() => buildWaUrl());

const waOfferCowUrl = (cow: IncompleteCowItem): string | null => {
    const mosque = props.orgProfile.mosque_name || 'Masjid Ar-Ridlo';
    const name = cow.variant_name || 'Sapi';
    const rem = remainingSlotsOf(cow);
    return buildWaUrl(
        `Assalamu'alaikum Panitia Qurban ${mosque}. Saya ingin menanyakan slot patungan ${name} (${cow.animal_code}) yang tersisa ${rem} slot.`,
    );
};

const cleanPageLabel = (label: string): string => {
    return label
        .replace(/&laquo;\s*Previous/i, 'Sebelumnya')
        .replace(/Next\s*&raquo;/i, 'Berikutnya')
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»');
};
</script>

<template>
    <PublicLayout>
        <Head :title="`Info & Rekap Qurban — ${orgProfile.organization_name || 'Remas Ar-Ridlo'}`" />

        <div class="space-y-6">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div class="space-y-1.5">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#57534E] hover:text-[#065F46]"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" />
                        Kembali ke Beranda
                    </Link>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917] sm:text-3xl">
                        Info &amp; Rekap Qurban
                    </h1>
                    <p
                        v-if="period && isIdulAdhaActive"
                        class="flex flex-wrap items-center gap-2 text-sm text-[#57534E]"
                    >
                        <span class="font-semibold text-[#065F46]">{{ period.name }}</span>
                        <span
                            v-if="!period.is_active"
                            class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2 py-0.5 text-[11px] font-semibold text-[#57534E]"
                        >
                            Arsip Periode
                        </span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/cek-qurban"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-bold text-[#1C1917] hover:border-[#065F46]/40 hover:text-[#065F46]"
                    >
                        <Search class="h-4 w-4 text-[#065F46]" />
                        Cek Status
                    </Link>
                    <Link
                        v-if="canRegisterOnline"
                        href="/ajukan-qurban"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                    >
                        <UserPlus class="h-4 w-4" />
                        Daftar Qurban
                    </Link>
                    <a
                        v-if="waUrl && isIdulAdhaActive"
                        :href="waUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                    >
                        <Phone class="h-4 w-4" />
                        Hubungi Panitia
                    </a>
                </div>
            </div>

            <!-- Inactive / Wrong Period -->
            <section v-if="!isIdulAdhaActive" class="rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center">
                <HeartHandshake v-if="effectivePeriodMode === 'ramadan'" class="mx-auto mb-2.5 h-9 w-9 text-[#065F46]" />
                <CalendarClock v-else class="mx-auto mb-2.5 h-9 w-9 text-[#065F46]" />
                <h2 class="text-base font-bold text-[#1C1917]">Layanan Qurban Sedang Tidak Aktif</h2>
                <p v-if="effectivePeriodMode === 'ramadan'" class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini periode aktif adalah <strong>{{ displayActivePeriodName || 'Ramadan' }}</strong>.
                    Informasi &amp; rekap Qurban dibuka saat periode Idul Adha — silakan akses layanan Zakat &amp; Takjil atau agenda masjid.
                </p>
                <p v-else class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini belum ada periode Idul Adha yang aktif. Silakan cek <strong>Jadwal Rutin</strong> dan <strong>Event</strong>
                    {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }} untuk kegiatan terbaru.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                    <Link
                        v-if="effectivePeriodMode === 'ramadan'"
                        href="/ajukan-zakat"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold"
                    >
                        <HeartHandshake class="h-4 w-4" />
                        Ajukan Zakat
                    </Link>
                    <Link
                        v-if="effectivePeriodMode === 'ramadan'"
                        href="/jadwal-takjil"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-semibold text-[#065F46] hover:bg-[#D1FAE5]"
                    >
                        Jadwal Takjil
                    </Link>
                    <Link
                        href="/cek-qurban"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        <Search class="h-4 w-4 text-[#065F46]" />
                        Cek Status Qurban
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
            </section>

            <!-- Empty: No Idul Adha period yet -->
            <section v-else-if="!period" class="rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center">
                <Layers class="mx-auto mb-2.5 h-9 w-9 text-[#A8A29E]" />
                <h2 class="text-base font-bold text-[#1C1917]">Belum Ada Periode Idul Adha</h2>
                <p class="mt-1 text-sm text-[#57534E]">
                    Informasi hewan qurban akan tampil setelah panitia membuat periode Idul Adha.
                </p>
            </section>

            <!-- Disabled by Admin -->
            <section v-else-if="!boardEnabled" class="rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center">
                <Info class="mx-auto mb-2.5 h-9 w-9 text-[#065F46]" />
                <h2 class="text-base font-bold text-[#1C1917]">Informasi Qurban Sedang Ditutup Sementara</h2>
                <p class="mt-1 text-sm text-[#57534E]">
                    Panitia sedang memperbarui rekap data. Silakan cek kembali beberapa saat lagi atau hubungi panitia.
                </p>
            </section>

            <!-- Active Content -->
            <template v-else-if="summary">
                <!-- KPI Grid -->
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="card-cash rounded-2xl p-5">
                        <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">Total Hewan</p>
                        <p class="mt-1 text-3xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ summary.total_animals }}
                            <span class="text-sm font-semibold text-[#57534E]">ekor</span>
                        </p>
                    </div>
                    <div class="card-rice rounded-2xl p-5">
                        <p class="text-xs font-bold tracking-wide text-[#B45309] uppercase">Slot Terisi</p>
                        <p class="mt-1 text-3xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ summary.total_slots_filled }}
                            <span class="text-base font-bold text-[#78716C]">/ {{ summary.total_slots_capacity }}</span>
                        </p>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white/80">
                            <div
                                class="h-full rounded-full bg-[#D97706]"
                                :style="{ width: `${progressPercent(summary.total_slots_filled, summary.total_slots_capacity)}%` }"
                            />
                        </div>
                    </div>
                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                        <p class="text-xs font-bold tracking-wide text-[#57534E] uppercase">Shohibul Qurban</p>
                        <p class="mt-1 flex items-center gap-2 text-3xl font-extrabold text-[#1C1917] tabular-nums">
                            <Users class="h-6 w-6 text-[#065F46]" />
                            {{ summary.total_participants }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                        <p class="text-xs font-bold tracking-wide text-[#57534E] uppercase">Status Eksekusi</p>
                        <p class="mt-1.5 text-sm font-bold text-[#065F46] tabular-nums">
                            Disembelih: {{ summary.slaughtered_count }} ekor
                        </p>
                        <p class="text-xs font-semibold text-[#57534E] tabular-nums">
                            Terdistribusi: {{ summary.distributed_count }} ekor
                        </p>
                    </div>
                </div>

                <!-- Breakdown Chips -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4">
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="item in typeCards"
                            :key="item.key"
                            class="inline-flex items-center gap-1.5 rounded-full border border-[#E7E5E4] bg-[#FAFAF9] px-3 py-1 text-xs font-bold text-[#1C1917] tabular-nums"
                        >
                            <span>{{ item.label }}:</span>
                            <span class="text-[#065F46]">{{ item.count }} ekor</span>
                            <span class="text-[#78716C]">({{ item.slots_filled }}/{{ item.slots_capacity }})</span>
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="st in statusBadges"
                            :key="st.key"
                            class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold tabular-nums"
                            :class="qurbanAnimalStatusClass(st.key)"
                        >
                            {{ st.label }}: {{ st.count }}
                        </span>
                    </div>
                </div>

                <!-- Open Cow Sharing Slots Banner (Public, Non-PII) -->
                <section
                    v-if="incompleteCowList.length > 0"
                    class="space-y-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-5"
                >
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div class="flex items-start gap-2.5">
                            <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-[#B45309]" />
                            <div>
                                <h2 class="text-sm font-extrabold text-[#1C1917]">
                                    Slot Patungan Sapi Masih Tersedia ({{ incompleteCowTotalSlots }} slot)
                                </h2>
                                <p class="mt-0.5 text-xs text-[#57534E]">
                                    Tersedia <strong>{{ incompleteCowList.length }}</strong> ekor sapi patungan yang belum penuh dan terbuka untuk jamaah.
                                </p>
                            </div>
                        </div>

                        <Link
                            v-if="canRegisterOnline"
                            href="/ajukan-qurban"
                            class="btn-emerald inline-flex min-h-9 w-fit shrink-0 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                        >
                            <UserPlus class="h-3.5 w-3.5" />
                            Ikut Patungan
                        </Link>
                    </div>

                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="cow in incompleteCowList"
                            :key="cow.id ?? cow.animal_code"
                            class="flex flex-col justify-between gap-2 rounded-xl border border-[#FDE68A] bg-white p-3.5"
                        >
                            <div class="space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm font-extrabold text-[#1C1917] tabular-nums">
                                            {{ cow.animal_code }}
                                        </p>
                                        <p class="truncate text-xs font-semibold text-[#065F46]">
                                            {{ cow.variant_name || 'Sapi' }}
                                            <template v-if="cow.label"> • {{ cow.label }}</template>
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-2 py-0.5 text-[10px] font-bold text-[#B45309] tabular-nums">
                                        Sisa {{ remainingSlotsOf(cow) }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-[11px] font-semibold text-[#57534E] tabular-nums">
                                    <span>Terisi {{ cow.shares_used }} / {{ cow.max_shares }} bagian</span>
                                    <span>{{ progressPercent(cow.shares_used, cow.max_shares) }}%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#F5F5F4]">
                                    <div
                                        class="h-full rounded-full bg-[#D97706]"
                                        :style="{ width: `${progressPercent(cow.shares_used, cow.max_shares)}%` }"
                                    />
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <Link
                                    v-if="canRegisterOnline"
                                    href="/ajukan-qurban"
                                    class="inline-flex min-h-8 flex-1 items-center justify-center rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 text-[11px] font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                                >
                                    Daftar Online
                                </Link>
                                <a
                                    v-if="waOfferCowUrl(cow)"
                                    :href="waOfferCowUrl(cow)!"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-8 items-center justify-center gap-1 rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-[11px] font-semibold text-[#57534E] hover:text-[#065F46]"
                                >
                                    <Phone class="h-3 w-3" />
                                    Tanya WA
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- List Section -->
                <template v-if="showList && animals">
                    <!-- Filters -->
                    <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4">
                        <div class="min-w-44 flex-1">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Hewan</label>
                            <select
                                v-model="animalTypeFilter"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Jenis</option>
                                <option value="sapi">Sapi (7 bagian)</option>
                                <option value="kambing">Kambing (1 bagian)</option>
                                <option value="domba">Domba (1 bagian)</option>
                            </select>
                        </div>
                        <div class="min-w-44 flex-1">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status</label>
                            <select
                                v-model="statusFilter"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Status</option>
                                <option value="registered">Terdaftar</option>
                                <option value="paid">Siap Sembelih</option>
                                <option value="slaughtered">Disembelih</option>
                                <option value="distributed">Terdistribusi</option>
                            </select>
                        </div>
                        <button
                            v-if="animalTypeFilter || statusFilter"
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#57534E] hover:text-[#1C1917]"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>

                    <p class="flex items-center gap-1.5 text-xs text-[#57534E]">
                        <Info class="h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                        Data kontak &amp; biaya bersifat privat pengurus. Nama dan alamat tampil sesuai pilihan privasi shohibul qurban.
                    </p>

                    <div v-if="animals.data.length === 0" class="rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center">
                        <Layers class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                        <p class="text-sm font-semibold text-[#57534E]">Tidak ada hewan qurban yang cocok dengan filter.</p>
                    </div>

                    <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="animal in animals.data"
                            :key="animal.id"
                            class="flex flex-col gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-5"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-base font-extrabold text-[#1C1917] tabular-nums">
                                        {{ animal.animal_code }}
                                    </p>
                                    <p class="text-xs font-semibold text-[#065F46]">
                                        {{ animal.variant_name || animal.animal_type_label }}
                                        <template v-if="animal.label"> • {{ animal.label }}</template>
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="qurbanAnimalStatusClass(animal.status)"
                                >
                                    {{ animal.status_label }}
                                </span>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs font-semibold text-[#57534E] tabular-nums">
                                    <span>Keterisian Slot</span>
                                    <span>{{ animal.shares_used }} / {{ animal.max_shares }} bagian</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[#F5F5F4]">
                                    <div
                                        class="h-full rounded-full transition-all"
                                        :class="animal.shares_used >= animal.max_shares ? 'bg-[#059669]' : 'bg-[#D97706]'"
                                        :style="{ width: `${progressPercent(animal.shares_used, animal.max_shares)}%` }"
                                    />
                                </div>
                                <p v-if="animal.slaughter_date" class="flex items-center gap-1.5 text-[11px] text-[#78716C] tabular-nums">
                                    <Calendar class="h-3.5 w-3.5 shrink-0" />
                                    Rencana sembelih: {{ formatDate(animal.slaughter_date) }}
                                </p>
                            </div>

                            <div class="space-y-2 border-t border-[#E7E5E4] pt-3 text-xs">
                                <p class="text-[11px] font-bold tracking-wider text-[#78716C] uppercase">
                                    Shohibul Qurban
                                </p>
                                <p v-if="animal.participants.length === 0" class="text-[#78716C] italic">
                                    Slot masih terbuka — belum ada peserta tercatat.
                                </p>
                                <div
                                    v-for="(p, idx) in animal.participants"
                                    :key="idx"
                                    class="flex items-start justify-between gap-2 rounded-xl bg-[#FAFAF9] px-3 py-2"
                                >
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#1C1917]">{{ p.display_name }}</p>
                                        <p v-if="p.display_on_behalf_of" class="text-[11px] text-[#57534E]">
                                            a.n. {{ p.display_on_behalf_of }}
                                        </p>
                                        <p v-if="p.display_address" class="mt-0.5 flex items-center gap-1 text-[11px] text-[#78716C]">
                                            <MapPin class="h-3 w-3 shrink-0" />
                                            <span>{{ p.display_address }}</span>
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2 py-0.5 text-[10px] font-bold text-[#065F46] tabular-nums">
                                        {{ p.share_count }} bag.
                                    </span>
                                </div>
                            </div>
                        </article>
                    </div>

                    <!-- Pagination -->
                    <nav v-if="animals.last_page > 1" class="flex flex-wrap items-center justify-center gap-1.5 pt-2">
                        <template v-for="(link, idx) in animals.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-xl border px-3 text-xs font-bold transition"
                                :class="
                                    link.active
                                        ? 'border-[#065F46] bg-[#065F46] text-white'
                                        : 'border-[#E7E5E4] bg-white text-[#57534E] hover:border-[#065F46]/40 hover:text-[#065F46]'
                                "
                            >
                                {{ cleanPageLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-semibold text-[#A8A29E]"
                            >
                                {{ cleanPageLabel(link.label) }}
                            </span>
                        </template>
                    </nav>
                </template>

                <div
                    v-else
                    class="flex items-center gap-2 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-4 text-sm text-[#57534E]"
                >
                    <Info class="h-4 w-4 shrink-0 text-[#065F46]" />
                    <span>Daftar rincian hewan &amp; peserta qurban sedang disembunyikan sementara oleh panitia.</span>
                </div>
            </template>
        </div>
    </PublicLayout>
</template>