<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ExternalLink,
    Eye,
    Image as ImageIcon,
    Layers,
    MapPin,
    Plus,
    RotateCcw,
    Search,
    Sparkles,
    Trash2,
    Undo2,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { eventCategoryLabel, formatDate } from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PeriodOption {
    id: number;
    name: string;
    is_active: boolean;
}

interface EventItem {
    id: number;
    period_id: number | null;
    title: string;
    slug: string;
    event_category: string;
    start_date: string;
    end_date: string | null;
    location: string | null;
    poster_path: string | null;
    status: string;
    sessions_count: number;
    deleted_at: string | null;
    period: { id: number; name: string } | null;
}

const props = defineProps<{
    events: {
        data: EventItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    periods: PeriodOption[];
    filters: {
        period_id: number | null;
        event_category: string;
        status: string;
        search: string;
        trashed: string;
    };
    canCreate: boolean;
}>();

const page = usePage();
const isAdmin = computed(
    () => (page.props.auth as Record<string, any> | undefined)?.user?.role === 'system_admin',
);

const categories = [
    { value: 'ramadan', label: 'Ramadan' },
    { value: 'idul_adha', label: 'Idul Adha' },
    { value: 'maulid', label: 'Maulid Nabi' },
    { value: 'isra_miraj', label: "Isra' Mi'raj" },
    { value: 'umum', label: 'Kegiatan Umum' },
];

const statusOptions = [
    { value: 'draft', label: 'Draf' },
    { value: 'published', label: 'Tayang' },
    { value: 'completed', label: 'Selesai' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

// Filters
const filterPeriod = ref(props.filters.period_id ? String(props.filters.period_id) : '');
const filterCategory = ref(props.filters.event_category || '');
const filterStatus = ref(props.filters.status || '');
const filterSearch = ref(props.filters.search || '');
const filterTrashed = ref(props.filters.trashed || '');

const applyFilters = () => {
    router.get(
        '/event',
        {
            period_id: filterPeriod.value || undefined,
            event_category: filterCategory.value || undefined,
            status: filterStatus.value || undefined,
            search: filterSearch.value.trim() || undefined,
            trashed: isAdmin.value && filterTrashed.value ? filterTrashed.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    filterPeriod.value = '';
    filterCategory.value = '';
    filterStatus.value = '';
    filterSearch.value = '';
    filterTrashed.value = '';
    router.get('/event', {}, { preserveState: true, preserveScroll: true, replace: true });
};

// Create modal
const createOpen = ref(false);
const posterInputRef = ref<HTMLInputElement | null>(null);
const defaultPeriodId = props.periods.find((p) => p.is_active)?.id ?? null;

const form = useForm({
    period_id: defaultPeriodId as number | null,
    title: '',
    event_category: 'ramadan',
    description: '',
    start_date: '',
    end_date: '',
    location: 'Masjid Ar-Ridlo',
    status: 'draft',
    poster: null as File | null,
});

const openCreate = () => {
    form.reset();
    form.period_id = defaultPeriodId;
    form.event_category = 'ramadan';
    form.location = 'Masjid Ar-Ridlo';
    form.status = 'draft';
    form.poster = null;
    form.clearErrors();
    createOpen.value = true;
};

const onPosterChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.poster = input.files?.[0] ?? null;
};

const submitCreate = () => {
    form.post('/event', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            if (posterInputRef.value) posterInputRef.value.value = '';
        },
    });
};

const restoreItem = (item: EventItem) => {
    router.post(`/event/${item.id}/restore`, {}, { preserveScroll: true });
};

const deleteTarget = ref<EventItem | null>(null);
const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(`/event/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <StaffLayout title="Event & Hari Besar">
        <Head title="Event & Hari Besar — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Event &amp; Hari Besar</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        Kelola agenda hari besar Islam beserta rundown sesi kegiatan.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/kegiatan"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-4 text-sm font-semibold text-[#57534E] transition hover:text-[#065F46]"
                    >
                        <ExternalLink class="h-4 w-4" />
                        Halaman Publik
                    </Link>
                    <button
                        v-if="canCreate"
                        type="button"
                        class="btn-emerald inline-flex min-h-11 w-fit items-center gap-2 rounded-xl px-4 text-sm font-bold shadow-sm"
                        @click="openCreate"
                    >
                        <Plus class="h-4 w-4" />
                        Buat Event Baru
                    </button>
                </div>
            </div>

            <!-- Filter Bar -->
            <form
                class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-12"
                @submit.prevent="applyFilters"
            >
                <div class="relative sm:col-span-3">
                    <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                    <input
                        v-model="filterSearch"
                        type="text"
                        placeholder="Cari judul event..."
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                    />
                </div>
                <select
                    v-model="filterCategory"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="c in categories" :key="c.value" :value="c.value">{{ c.label }}</option>
                </select>
                <select
                    v-model="filterPeriod"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Periode</option>
                    <option v-for="p in periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                </select>
                <select
                    v-model="filterStatus"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    <option v-for="s in statusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
                <select
                    v-if="isAdmin"
                    v-model="filterTrashed"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-2 text-sm sm:col-span-1 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Aktif</option>
                    <option value="with">+Arsip</option>
                    <option value="only">Arsip</option>
                </select>
                <div class="flex gap-2" :class="isAdmin ? 'sm:col-span-2' : 'sm:col-span-3'">
                    <button type="submit" class="btn-emerald min-h-10 flex-1 rounded-xl px-3 text-xs font-bold">
                        Filter
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E7E5E4] px-3 text-[#57534E] hover:bg-[#F5F5F4]"
                        @click="resetFilters"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </button>
                </div>
            </form>

            <!-- Empty State -->
            <div
                v-if="events.data.length === 0"
                class="rounded-2xl border border-[#E7E5E4] bg-white px-6 py-12 text-center"
            >
                <Sparkles class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                <p class="text-sm font-semibold text-[#57534E]">Belum ada event yang ditemukan.</p>
            </div>

            <!-- Grid -->
            <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="item in events.data"
                    :key="item.id"
                    class="flex flex-col overflow-hidden rounded-2xl border bg-white transition hover:shadow-sm"
                    :class="item.deleted_at ? 'border-[#FECACA] opacity-85' : 'border-[#E7E5E4]'"
                >
                    <div class="relative h-36 bg-[#ECFDF5]">
                        <img
                            v-if="item.poster_path"
                            :src="`/storage/${item.poster_path}`"
                            :alt="item.title"
                            class="h-full w-full object-cover"
                        />
                        <div v-else class="bg-hero-remas flex h-full w-full items-center justify-center text-white/80">
                            <Sparkles class="h-10 w-10" />
                        </div>
                        <div class="absolute top-3 left-3">
                            <span class="rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-bold text-[#B45309] shadow-sm">
                                {{ eventCategoryLabel(item.event_category) }}
                            </span>
                        </div>
                        <div class="absolute top-3 right-3">
                            <span
                                v-if="item.deleted_at"
                                class="rounded-full border border-[#FECACA] bg-[#FEF2F2] px-2 py-0.5 text-[11px] font-bold text-[#B91C1C]"
                            >
                                Diarsipkan
                            </span>
                            <StatusBadge v-else :value="item.status" />
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col justify-between gap-4 p-4">
                        <div class="space-y-1.5">
                            <h3 class="line-clamp-2 text-base font-extrabold text-[#1C1917]">
                                {{ item.title }}
                            </h3>
                            <p v-if="item.period" class="text-[11px] font-semibold text-[#065F46]">
                                {{ item.period.name }}
                            </p>
                            <div class="space-y-1 text-xs text-[#57534E]">
                                <p class="flex items-center gap-1.5 tabular-nums">
                                    <CalendarDays class="h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                                    {{ formatDate(item.start_date) }}
                                    <template v-if="item.end_date">– {{ formatDate(item.end_date) }}</template>
                                </p>
                                <p v-if="item.location" class="flex items-center gap-1.5">
                                    <MapPin class="h-3.5 w-3.5 shrink-0 text-[#78716C]" />
                                    <span class="truncate">{{ item.location }}</span>
                                </p>
                                <p class="flex items-center gap-1.5 tabular-nums">
                                    <Layers class="h-3.5 w-3.5 shrink-0 text-[#D97706]" />
                                    {{ item.sessions_count }} Sesi Rundown
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-[#E7E5E4] pt-3">
                            <button
                                v-if="item.deleted_at && isAdmin"
                                type="button"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-3 text-xs font-bold text-[#065F46]"
                                @click="restoreItem(item)"
                            >
                                <Undo2 class="h-3.5 w-3.5" /> Pulihkan
                            </button>
                            <template v-else>
                                <button
                                    v-if="isAdmin"
                                    type="button"
                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 text-[#B91C1C]"
                                    aria-label="Arsipkan event"
                                    @click="deleteTarget = item"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                                <Link
                                    v-if="['published', 'completed', 'cancelled'].includes(item.status)"
                                    :href="`/kegiatan/${item.slug}`"
                                    class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-2.5 text-xs font-semibold text-[#57534E] hover:text-[#065F46]"
                                    title="Lihat halaman publik"
                                >
                                    <ExternalLink class="h-3.5 w-3.5" />
                                </Link>
                                <Link
                                    :href="`/event/${item.id}`"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                    Kelola &amp; Sesi
                                </Link>
                            </template>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div
                v-if="events.links.length > 3"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3 text-xs"
            >
                <p class="text-[#57534E] tabular-nums">
                    Menampilkan {{ events.from ?? 0 }}–{{ events.to ?? 0 }} dari {{ events.total }} event
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in events.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-lg border px-2.5 py-1 font-semibold"
                            :class="
                                link.active
                                    ? 'border-[#065F46] bg-[#065F46] text-white'
                                    : 'border-[#E7E5E4] bg-white text-[#57534E]'
                            "
                        >
                            {{ cleanPageLabel(link.label) }}
                        </Link>
                        <span v-else class="rounded-lg border border-[#E7E5E4] px-2.5 py-1 text-[#A8A29E]">
                            {{ cleanPageLabel(link.label) }}
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <!-- Create Event Modal -->
        <div v-if="createOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="createOpen = false" />
            <div class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">Buat Event Baru</h3>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]"
                        @click="createOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Judul Event *</label>
                        <input
                            v-model="form.title"
                            type="text"
                            maxlength="200"
                            required
                            placeholder="Contoh: Semarak Ramadan 1448 H"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                        <p v-if="form.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.title }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Kategori *</label>
                            <select
                                v-model="form.event_category"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            >
                                <option v-for="c in categories" :key="c.value" :value="c.value">{{ c.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Periode</label>
                            <select
                                v-model="form.period_id"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            >
                                <option :value="null">Tanpa periode</option>
                                <option v-for="p in periods" :key="p.id" :value="p.id">{{ p.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Mulai *</label>
                            <input
                                v-model="form.start_date"
                                type="date"
                                required
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                            <p v-if="form.errors.start_date" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.start_date }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Selesai</label>
                            <input
                                v-model="form.end_date"
                                type="date"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                            <p v-if="form.errors.end_date" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.end_date }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Lokasi</label>
                            <input
                                v-model="form.location"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status *</label>
                            <select
                                v-model="form.status"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            >
                                <option v-for="s in statusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Deskripsi Singkat</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Poster Event (maks. 2 MB)</label>
                        <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-xs font-semibold hover:bg-[#F5F5F4]">
                            <ImageIcon class="h-4 w-4 text-[#065F46]" />
                            {{ form.poster ? form.poster.name : 'Pilih Poster' }}
                            <input
                                ref="posterInputRef"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="hidden"
                                @change="onPosterChange"
                            />
                        </label>
                        <p v-if="form.errors.poster" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.poster }}</p>
                    </div>

                    <p class="text-[11px] text-[#78716C]">
                        Rangkaian sesi (rundown) dapat ditambahkan langsung di halaman detail event setelah dibuat.
                    </p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] px-4 text-sm font-semibold text-[#57534E]"
                            @click="createOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn-emerald min-h-10 rounded-xl px-5 text-sm font-bold disabled:opacity-60"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan & Buka Detail' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Modal -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="deleteTarget = null" />
            <div class="relative w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Arsipkan Event?</h3>
                <p class="text-sm text-[#57534E]">
                    Event <strong>{{ deleteTarget.title }}</strong> akan di-soft-delete. System Admin dapat memulihkannya kapan saja.
                </p>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] px-4 text-sm font-semibold text-[#57534E]"
                        @click="deleteTarget = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="min-h-10 rounded-xl bg-[#DC2626] px-4 text-sm font-bold text-white"
                        @click="confirmDelete"
                    >
                        Ya, Arsipkan
                    </button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>