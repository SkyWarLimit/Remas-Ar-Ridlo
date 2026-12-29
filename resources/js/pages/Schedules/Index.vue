<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    ExternalLink,
    Image as ImageIcon,
    MapPin,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Undo2,
    User,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDate, scheduleTypeLabel } from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface ScheduleItem {
    id: number;
    schedule_type: string;
    event_date: string;
    start_time: string | null;
    speaker_name: string | null;
    imam_name: string | null;
    muadzin_name: string | null;
    topic: string | null;
    location: string | null;
    poster_path: string | null;
    note: string | null;
    status: string;
    deleted_at: string | null;
    creator: { id: number; name: string } | null;
}

const props = defineProps<{
    schedules: {
        data: ScheduleItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: {
        schedule_type: string;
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

const scheduleTypes = [
    { value: 'pengajian_ahad_subuh', label: 'Pengajian Ahad Subuh', hint: 'Hari Minggu (Ahad)' },
    { value: 'pengajian_ahad_maghrib', label: 'Pengajian Ahad Maghrib', hint: 'Hari Minggu (Ahad)' },
    { value: 'khotib_jumat', label: 'Khotib Jumat', hint: 'Hari Jumat' },
];

const statusOptions = [
    { value: 'draft', label: 'Draf' },
    { value: 'published', label: 'Tayang' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

const toDateInput = (val: string | null) => (val ? String(val).slice(0, 10) : '');
const toTimeInput = (val: string | null) => (val ? String(val).slice(0, 5) : '');

// Filter
const filterType = ref(props.filters.schedule_type || '');
const filterStatus = ref(props.filters.status || '');
const filterSearch = ref(props.filters.search || '');
const filterTrashed = ref(props.filters.trashed || '');

const applyFilters = () => {
    router.get(
        '/jadwal-rutin',
        {
            schedule_type: filterType.value || undefined,
            status: filterStatus.value || undefined,
            search: filterSearch.value.trim() || undefined,
            trashed: isAdmin.value && filterTrashed.value ? filterTrashed.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    filterType.value = '';
    filterStatus.value = '';
    filterSearch.value = '';
    filterTrashed.value = '';
    router.get('/jadwal-rutin', {}, { preserveState: true, preserveScroll: true, replace: true });
};

// Modal Create / Edit
const modalOpen = ref(false);
const editingItem = ref<ScheduleItem | null>(null);
const posterInputRef = ref<HTMLInputElement | null>(null);

const form = useForm({
    schedule_type: 'pengajian_ahad_subuh',
    event_date: '',
    start_time: '',
    speaker_name: '',
    imam_name: '',
    muadzin_name: '',
    topic: '',
    location: 'Masjid Ar-Ridlo',
    note: '',
    status: 'draft',
    poster: null as File | null,
});

const openCreate = () => {
    editingItem.value = null;
    form.reset();
    form.schedule_type = 'pengajian_ahad_subuh';
    form.location = 'Masjid Ar-Ridlo';
    form.status = 'draft';
    form.poster = null;
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (item: ScheduleItem) => {
    editingItem.value = item;
    form.schedule_type = item.schedule_type;
    form.event_date = toDateInput(item.event_date);
    form.start_time = toTimeInput(item.start_time);
    form.speaker_name = item.speaker_name ?? '';
    form.imam_name = item.imam_name ?? '';
    form.muadzin_name = item.muadzin_name ?? '';
    form.topic = item.topic ?? '';
    form.location = item.location ?? '';
    form.note = item.note ?? '';
    form.status = item.status;
    form.poster = null;
    form.clearErrors();
    modalOpen.value = true;
};

const onPosterChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.poster = input.files?.[0] ?? null;
};

const submitForm = () => {
    form.transform((data) => data);

    if (!editingItem.value) {
        form.post('/jadwal-rutin', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                if (posterInputRef.value) posterInputRef.value.value = '';
            },
        });
        return;
    }

    const url = `/jadwal-rutin/${editingItem.value.id}`;
    if (form.poster) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                if (posterInputRef.value) posterInputRef.value.value = '';
            },
            onFinish: () => {
                form.transform((data) => data);
            },
        });
    } else {
        form.put(url, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const deleteTarget = ref<ScheduleItem | null>(null);
const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(`/jadwal-rutin/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};

const restoreItem = (item: ScheduleItem) => {
    router.post(`/jadwal-rutin/${item.id}/restore`, {}, { preserveScroll: true });
};

const selectedTypeHint = computed(
    () => scheduleTypes.find((t) => t.value === form.schedule_type)?.hint ?? '',
);

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <StaffLayout title="Jadwal Rutin Masjid">
        <Head title="Jadwal Rutin — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Jadwal Rutin Masjid</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        Pengajian Ahad Subuh, Pengajian Ahad Maghrib, dan Khotib Jumat.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/agenda-rutin"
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
                        Tambah Jadwal
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <form
                class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-12"
                @submit.prevent="applyFilters"
            >
                <div class="relative sm:col-span-4">
                    <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                    <input
                        v-model="filterSearch"
                        type="text"
                        placeholder="Cari pemateri, imam, atau tema..."
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                    />
                </div>
                <select
                    v-model="filterType"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-3 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Jenis</option>
                    <option v-for="t in scheduleTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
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
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-1 focus:border-[#065F46] focus:outline-none"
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
                v-if="schedules.data.length === 0"
                class="rounded-2xl border border-[#E7E5E4] bg-white px-6 py-12 text-center"
            >
                <CalendarClock class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                <p class="text-sm font-semibold text-[#57534E]">Belum ada jadwal rutin yang sesuai filter.</p>
            </div>

            <!-- Cards Grid -->
            <div v-else class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="item in schedules.data"
                    :key="item.id"
                    class="flex flex-col justify-between gap-4 rounded-2xl border bg-white p-5 transition"
                    :class="item.deleted_at ? 'border-[#FECACA] bg-[#FEF2F2]/30 opacity-85' : 'border-[#E7E5E4]'"
                >
                    <div class="flex gap-4">
                        <img
                            v-if="item.poster_path"
                            :src="`/storage/${item.poster_path}`"
                            :alt="item.topic || scheduleTypeLabel(item.schedule_type)"
                            class="h-20 w-20 shrink-0 rounded-xl border border-[#E7E5E4] object-cover"
                        />
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#065F46]">
                                    {{ scheduleTypeLabel(item.schedule_type) }}
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <span
                                        v-if="item.deleted_at"
                                        class="rounded-full border border-[#FECACA] bg-[#FEF2F2] px-2 py-0.5 text-[11px] font-bold text-[#B91C1C]"
                                    >
                                        Diarsipkan
                                    </span>
                                    <StatusBadge v-else :value="item.status" />
                                </div>
                            </div>
                            <p class="text-sm font-bold text-[#1C1917] tabular-nums">
                                {{ formatDate(item.event_date) }}
                                <template v-if="item.start_time"> • {{ item.start_time.slice(0, 5) }} WIB</template>
                            </p>
                            <p v-if="item.topic" class="text-sm font-semibold text-[#44403C]">{{ item.topic }}</p>
                            <div class="space-y-0.5 text-xs text-[#57534E]">
                                <p v-if="item.speaker_name" class="flex items-center gap-1.5">
                                    <User class="h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                                    Pemateri / Khotib: <strong class="text-[#1C1917]">{{ item.speaker_name }}</strong>
                                </p>
                                <p v-if="item.imam_name || item.muadzin_name">
                                    <span v-if="item.imam_name">Imam: {{ item.imam_name }}</span>
                                    <span v-if="item.imam_name && item.muadzin_name"> • </span>
                                    <span v-if="item.muadzin_name">Muadzin: {{ item.muadzin_name }}</span>
                                </p>
                                <p v-if="item.location" class="flex items-center gap-1.5">
                                    <MapPin class="h-3.5 w-3.5 shrink-0 text-[#78716C]" />
                                    {{ item.location }}
                                </p>
                                <p v-if="item.note" class="italic text-[#78716C]">{{ item.note }}</p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="canCreate || isAdmin"
                        class="flex items-center justify-end gap-2 border-t border-[#E7E5E4] pt-3"
                    >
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
                                v-if="canCreate"
                                type="button"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                                @click="openEdit(item)"
                            >
                                <Pencil class="h-3.5 w-3.5" /> Edit
                            </button>
                            <button
                                v-if="isAdmin"
                                type="button"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-bold text-[#B91C1C]"
                                @click="deleteTarget = item"
                            >
                                <Trash2 class="h-3.5 w-3.5" /> Arsipkan
                            </button>
                        </template>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div
                v-if="schedules.links.length > 3"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3 text-xs"
            >
                <p class="text-[#57534E] tabular-nums">
                    Menampilkan {{ schedules.from ?? 0 }}–{{ schedules.to ?? 0 }} dari {{ schedules.total }} jadwal
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in schedules.links" :key="i">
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

        <!-- Modal Create/Edit -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="modalOpen = false" />
            <div class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">
                        {{ editingItem ? 'Edit Jadwal Rutin' : 'Tambah Jadwal Rutin' }}
                    </h3>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]"
                        @click="modalOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitForm">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Jadwal *</label>
                            <select
                                v-model="form.schedule_type"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            >
                                <option v-for="t in scheduleTypes" :key="t.value" :value="t.value">
                                    {{ t.label }}
                                </option>
                            </select>
                            <p v-if="selectedTypeHint" class="mt-1 text-[11px] font-medium text-[#065F46]">
                                Ketentuan hari: {{ selectedTypeHint }}
                            </p>
                            <p v-if="form.errors.schedule_type" class="mt-1 text-xs text-[#B91C1C]">
                                {{ form.errors.schedule_type }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal *</label>
                            <input
                                v-model="form.event_date"
                                type="date"
                                required
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                            <p v-if="form.errors.event_date" class="mt-1 text-xs text-[#B91C1C]">
                                {{ form.errors.event_date }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jam Mulai (opsional)</label>
                            <input
                                v-model="form.start_time"
                                type="time"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                            <p v-if="form.errors.start_time" class="mt-1 text-xs text-[#B91C1C]">
                                {{ form.errors.start_time }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tema / Judul Kajian</label>
                            <input
                                v-model="form.topic"
                                type="text"
                                placeholder="Contoh: Keutamaan Menyambut Ramadan"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Pemateri / Khotib</label>
                            <input
                                v-model="form.speaker_name"
                                type="text"
                                placeholder="Ustadz ..."
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Imam (opsional)</label>
                            <input
                                v-model="form.imam_name"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Muadzin (opsional)</label>
                            <input
                                v-model="form.muadzin_name"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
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
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Catatan (mis. alasan libur/batal)</label>
                        <textarea
                            v-model="form.note"
                            rows="2"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-[#57534E]">Poster Publik (JPG/PNG/WebP, maks. 2 MB)</label>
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
                        <p v-if="form.errors.poster" class="text-xs text-[#B91C1C]">{{ form.errors.poster }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] px-4 text-sm font-semibold text-[#57534E]"
                            @click="modalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn-emerald min-h-10 rounded-xl px-5 text-sm font-bold disabled:opacity-60"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Jadwal' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Archive Confirm Modal -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="deleteTarget = null" />
            <div class="relative w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Arsipkan Jadwal Rutin?</h3>
                <p class="text-sm text-[#57534E]">
                    Jadwal <strong>{{ scheduleTypeLabel(deleteTarget.schedule_type) }}</strong> ({{ formatDate(deleteTarget.event_date) }}) akan di-soft-delete dan dapat dipulihkan kembali oleh System Admin.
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