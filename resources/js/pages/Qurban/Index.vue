<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarRange,
    ExternalLink,
    Eye,
    Layers,
    Plus,
    RotateCcw,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import {
    formatDate,
    formatRupiah,
    qurbanAnimalStatusClass,
    qurbanAnimalStatusLabel,
    qurbanAnimalTypeLabel,
} from '@/lib/format';

interface PeriodItem {
    id: number;
    name: string;
    type: string;
    is_active: boolean;
}

interface AnimalRow {
    id: number;
    period_id: number;
    animal_code: string;
    animal_type: string;
    max_shares: number;
    label: string | null;
    estimated_weight_kg: string | number | null;
    price_amount: number | null;
    slaughter_date: string | null;
    status: string;
    participants_count: number;
    participants_sum_share_count: string | number | null;
    deleted_at: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedAnimals {
    data: AnimalRow[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

interface OptionItem {
    value: string;
    label: string;
    max_shares?: number;
}

interface SummaryData {
    total_animals: number;
    total_slots_capacity: number;
    total_slots_filled: number;
    total_participants: number;
    slaughtered_count: number;
    distributed_count: number;
    by_type: Record<string, { label: string; count: number; slots_capacity: number; slots_filled: number }>;
}

const props = defineProps<{
    periods: PeriodItem[];
    selectedPeriod: PeriodItem | null;
    animals: PaginatedAnimals;
    summary: SummaryData | null;
    animalTypes: OptionItem[];
    animalStatuses: OptionItem[];
    filters: {
        period_id: number | null;
        animal_type: string;
        status: string;
        search: string;
        trashed: string;
    };
    canCreate: boolean;
    isAdmin: boolean;
}>();

const filterPeriodId = ref<string>(props.filters.period_id ? String(props.filters.period_id) : '');
const filterType = ref(props.filters.animal_type || '');
const filterStatus = ref(props.filters.status || '');
const filterSearch = ref(props.filters.search || '');
const filterTrashed = ref(props.filters.trashed || '');

const applyFilters = () => {
    router.get(
        '/qurban',
        {
            period_id: filterPeriodId.value || undefined,
            animal_type: filterType.value || undefined,
            status: filterStatus.value || undefined,
            search: filterSearch.value.trim() || undefined,
            trashed: props.isAdmin && filterTrashed.value ? filterTrashed.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    filterType.value = '';
    filterStatus.value = '';
    filterSearch.value = '';
    filterTrashed.value = '';
    applyFilters();
};

const sharesUsed = (animal: AnimalRow): number => Number(animal.participants_sum_share_count ?? 0);

const progressPercent = (used: number, max: number): number => {
    if (max <= 0) return 0;
    return Math.min(100, Math.round((used / max) * 100));
};

// --- Modal Tambah Hewan ---
const showCreateModal = ref(false);
const createForm = useForm({
    period_id: props.selectedPeriod?.id ? String(props.selectedPeriod.id) : '',
    animal_type: 'sapi',
    animal_code: '',
    label: '',
    estimated_weight_kg: '',
    price_amount: '',
    slaughter_date: '',
    status: 'registered',
    notes: '',
});

const formLevelError = computed(() => (createForm.errors as Record<string, string | undefined>).form);

const openCreateModal = () => {
    createForm.clearErrors();
    createForm.period_id = props.selectedPeriod?.id
        ? String(props.selectedPeriod.id)
        : props.periods[0]?.id
          ? String(props.periods[0].id)
          : '';
    showCreateModal.value = true;
};

const closeCreateModal = () => {
    showCreateModal.value = false;
};

const submitCreate = () => {
    createForm.post('/qurban', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset('animal_code', 'label', 'estimated_weight_kg', 'price_amount', 'slaughter_date', 'notes');
        },
    });
};

const restoreAnimal = (animal: AnimalRow) => {
    if (!window.confirm(`Pulihkan hewan ${animal.animal_code} dari arsip?`)) return;
    router.post(`/qurban/${animal.id}/restore`, {}, { preserveScroll: true });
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
    <StaffLayout title="Kelola Qurban">
        <Head title="Kelola Qurban — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Kelola Hewan &amp; Peserta Qurban</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        Kelola hewan qurban (Sapi 7 bagian, Kambing/Domba 1 bagian) dan data shohibul qurban per periode Idul Adha.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/info-qurban"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-semibold text-[#57534E] hover:text-[#065F46]"
                    >
                        <ExternalLink class="h-4 w-4" />
                        Lihat Halaman Publik
                    </Link>
                    <button
                        v-if="canCreate && periods.length > 0"
                        type="button"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                        @click="openCreateModal"
                    >
                        <Plus class="h-4 w-4" />
                        Tambah Hewan
                    </button>
                </div>
            </div>

            <!-- No Idul Adha Period Yet -->
            <section v-if="periods.length === 0" class="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <CalendarRange class="mt-0.5 h-5 w-5 shrink-0 text-[#B45309]" />
                        <div>
                            <h3 class="text-sm font-extrabold text-[#1C1917]">Belum Ada Periode Idul Adha</h3>
                            <p class="mt-0.5 text-xs text-[#57534E]">
                                Buat periode bertipe <strong>Idul Adha</strong> terlebih dahulu di menu Periode sebelum menambahkan data hewan qurban.
                            </p>
                        </div>
                    </div>
                    <Link
                        href="/periode"
                        class="btn-emerald inline-flex min-h-9 w-fit shrink-0 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                    >
                        Buka Menu Periode
                    </Link>
                </div>
            </section>

            <template v-else>
                <!-- Summary Cards -->
                <div v-if="summary" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="card-cash rounded-2xl p-4">
                        <p class="text-[11px] font-bold tracking-wide text-[#065F46] uppercase">Total Hewan</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ summary.total_animals }} <span class="text-xs font-semibold text-[#57534E]">ekor</span>
                        </p>
                        <p class="mt-0.5 text-[11px] text-[#57534E] tabular-nums">
                            Sapi {{ summary.by_type.sapi?.count ?? 0 }} • Kambing {{ summary.by_type.kambing?.count ?? 0 }} • Domba {{ summary.by_type.domba?.count ?? 0 }}
                        </p>
                    </div>
                    <div class="card-rice rounded-2xl p-4">
                        <p class="text-[11px] font-bold tracking-wide text-[#B45309] uppercase">Slot Terisi</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ summary.total_slots_filled }}
                            <span class="text-sm font-bold text-[#78716C]">/ {{ summary.total_slots_capacity }}</span>
                        </p>
                        <p class="mt-0.5 text-[11px] text-[#57534E] tabular-nums">{{ summary.total_participants }} peserta terdaftar</p>
                    </div>
                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                        <p class="text-[11px] font-bold tracking-wide text-[#57534E] uppercase">Disembelih</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#065F46] tabular-nums">
                            {{ summary.slaughtered_count }} <span class="text-xs font-semibold text-[#78716C]">ekor</span>
                        </p>
                    </div>
                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                        <p class="text-[11px] font-bold tracking-wide text-[#57534E] uppercase">Terdistribusi</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#065F46] tabular-nums">
                            {{ summary.distributed_count }} <span class="text-xs font-semibold text-[#78716C]">ekor</span>
                        </p>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                    <form class="grid gap-3 md:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Periode Idul Adha</label>
                            <select
                                v-model="filterPeriodId"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                @change="applyFilters"
                            >
                                <option v-for="p in periods" :key="p.id" :value="String(p.id)">
                                    {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Cari Kode / Label</label>
                            <div class="relative">
                                <Search class="pointer-events-none absolute top-3 left-3 h-4 w-4 text-[#78716C]" />
                                <input
                                    v-model="filterSearch"
                                    type="text"
                                    placeholder="SP-001 / RT 02..."
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Hewan</label>
                            <select
                                v-model="filterType"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Jenis</option>
                                <option v-for="t in animalTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status</label>
                            <select
                                v-model="filterStatus"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Status</option>
                                <option v-for="s in animalStatuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                        </div>

                        <div v-if="isAdmin">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Arsip</label>
                            <select
                                v-model="filterTrashed"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Hanya Aktif</option>
                                <option value="with">Termasuk Arsip</option>
                                <option value="only">Hanya Arsip</option>
                            </select>
                        </div>

                        <div class="flex items-end gap-2 md:col-span-2 lg:col-span-5">
                            <button
                                type="submit"
                                class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                            >
                                Terapkan Filter
                            </button>
                            <button
                                type="button"
                                class="inline-flex min-h-9 items-center rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Table / List -->
                <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <div v-if="animals.data.length === 0" class="px-5 py-14 text-center">
                        <Layers class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                        <p class="text-sm font-semibold text-[#57534E]">Belum ada data hewan qurban yang ditampilkan.</p>
                    </div>

                    <!-- Desktop Table -->
                    <div v-else class="hidden overflow-x-auto md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                                <tr>
                                    <th class="px-5 py-3">Kode &amp; Label</th>
                                    <th class="px-4 py-3">Jenis</th>
                                    <th class="px-4 py-3">Slot Terisi</th>
                                    <th class="px-4 py-3">Harga (Privat)</th>
                                    <th class="px-4 py-3">Jadwal Sembelih</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                <tr v-for="animal in animals.data" :key="animal.id" class="hover:bg-[#FAFAF9]/70">
                                    <td class="px-5 py-3.5">
                                        <p class="font-extrabold text-[#1C1917] tabular-nums">{{ animal.animal_code }}</p>
                                        <p v-if="animal.label" class="text-xs text-[#57534E]">{{ animal.label }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-semibold text-[#1C1917]">
                                        {{ qurbanAnimalTypeLabel(animal.animal_type) }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="w-36 space-y-1">
                                            <p class="text-xs font-bold text-[#1C1917] tabular-nums">
                                                {{ sharesUsed(animal) }} / {{ animal.max_shares }} bagian
                                                <span class="font-normal text-[#78716C]">({{ animal.participants_count }} org)</span>
                                            </p>
                                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#F5F5F4]">
                                                <div
                                                    class="h-full rounded-full"
                                                    :class="sharesUsed(animal) >= animal.max_shares ? 'bg-[#059669]' : 'bg-[#D97706]'"
                                                    :style="{ width: `${progressPercent(sharesUsed(animal), animal.max_shares)}%` }"
                                                />
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-semibold text-[#57534E] tabular-nums">
                                        {{ animal.price_amount !== null ? formatRupiah(animal.price_amount) : '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-[#57534E] tabular-nums">
                                        {{ formatDate(animal.slaughter_date) }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap gap-1">
                                            <span
                                                class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                                :class="qurbanAnimalStatusClass(animal.status)"
                                            >
                                                {{ qurbanAnimalStatusLabel(animal.status) }}
                                            </span>
                                            <span
                                                v-if="animal.deleted_at"
                                                class="rounded-full border border-[#FECACA] bg-[#FEF2F2] px-2 py-0.5 text-[10px] font-bold text-[#B91C1C]"
                                            >
                                                Arsip
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <button
                                            v-if="animal.deleted_at && isAdmin"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#065F46]"
                                            @click="restoreAnimal(animal)"
                                        >
                                            <RotateCcw class="h-3.5 w-3.5" />
                                            Pulihkan
                                        </button>
                                        <Link
                                            v-else-if="!animal.deleted_at"
                                            :href="`/qurban/${animal.id}`"
                                            class="inline-flex items-center gap-1 rounded-xl border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-bold text-[#1C1917] hover:border-[#065F46]/40 hover:text-[#065F46]"
                                        >
                                            <Eye class="h-3.5 w-3.5" />
                                            Detail
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Stacked Cards -->
                    <div v-if="animals.data.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                        <div v-for="animal in animals.data" :key="animal.id" class="space-y-2.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-extrabold text-[#1C1917] tabular-nums">
                                        {{ animal.animal_code }}
                                        <span class="ml-1 text-xs font-semibold text-[#57534E]">• {{ qurbanAnimalTypeLabel(animal.animal_type) }}</span>
                                    </p>
                                    <p v-if="animal.label" class="text-xs text-[#57534E]">{{ animal.label }}</p>
                                </div>
                                <span
                                    class="rounded-full border px-2 py-0.5 text-[11px] font-bold"
                                    :class="qurbanAnimalStatusClass(animal.status)"
                                >
                                    {{ qurbanAnimalStatusLabel(animal.status) }}
                                </span>
                            </div>

                            <div class="space-y-1">
                                <p class="text-xs font-semibold text-[#57534E] tabular-nums">
                                    Slot: {{ sharesUsed(animal) }} / {{ animal.max_shares }} bagian ({{ animal.participants_count }} peserta)
                                </p>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#F5F5F4]">
                                    <div
                                        class="h-full rounded-full"
                                        :class="sharesUsed(animal) >= animal.max_shares ? 'bg-[#059669]' : 'bg-[#D97706]'"
                                        :style="{ width: `${progressPercent(sharesUsed(animal), animal.max_shares)}%` }"
                                    />
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <span class="text-xs text-[#78716C] tabular-nums">
                                    {{ animal.price_amount !== null ? formatRupiah(animal.price_amount) : 'Harga belum diisi' }}
                                </span>
                                <button
                                    v-if="animal.deleted_at && isAdmin"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#065F46]"
                                    @click="restoreAnimal(animal)"
                                >
                                    <RotateCcw class="h-3.5 w-3.5" />
                                    Pulihkan
                                </button>
                                <Link
                                    v-else-if="!animal.deleted_at"
                                    :href="`/qurban/${animal.id}`"
                                    class="inline-flex items-center gap-1 rounded-xl border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-bold text-[#1C1917]"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                    Detail
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <nav v-if="animals.last_page > 1" class="flex flex-wrap items-center justify-center gap-1.5">
                    <template v-for="(link, idx) in animals.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-xl border px-3 text-xs font-bold"
                            :class="
                                link.active
                                    ? 'border-[#065F46] bg-[#065F46] text-white'
                                    : 'border-[#E7E5E4] bg-white text-[#57534E]'
                            "
                        >
                            {{ cleanPageLabel(link.label) }}
                        </Link>
                        <span
                            v-else
                            class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs text-[#A8A29E]"
                        >
                            {{ cleanPageLabel(link.label) }}
                        </span>
                    </template>
                </nav>
            </template>
        </div>

        <!-- Modal Tambah Hewan -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="closeCreateModal" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-[#E7E5E4] pb-3">
                    <h3 class="text-base font-extrabold text-[#1C1917]">Tambah Hewan Qurban</h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="closeCreateModal">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-3.5" @submit.prevent="submitCreate">
                    <div v-if="formLevelError" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-medium text-[#B91C1C]">
                        {{ formLevelError }}
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Periode Idul Adha *</label>
                        <select v-model="createForm.period_id" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                            <option v-for="p in periods" :key="p.id" :value="String(p.id)">
                                {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                            </option>
                        </select>
                        <p v-if="createForm.errors.period_id" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.period_id }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Hewan *</label>
                            <select v-model="createForm.animal_type" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                                <option v-for="t in animalTypes" :key="t.value" :value="t.value">
                                    {{ t.label }} (maks {{ t.max_shares }} bagian)
                                </option>
                            </select>
                            <p v-if="createForm.errors.animal_type" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.animal_type }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Kode Hewan (opsional)</label>
                            <input
                                v-model="createForm.animal_code"
                                type="text"
                                maxlength="40"
                                placeholder="Otomatis (mis. SP-001)"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm uppercase"
                            />
                            <p v-if="createForm.errors.animal_code" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.animal_code }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Label / Keterangan Singkat (opsional)</label>
                        <input
                            v-model="createForm.label"
                            type="text"
                            maxlength="120"
                            placeholder="Contoh: Sapi Limosin Kelompok RT 02"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        />
                        <p v-if="createForm.errors.label" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.label }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Perkiraan Bobot (kg)</label>
                            <input
                                v-model="createForm.estimated_weight_kg"
                                type="number"
                                step="0.01"
                                min="1"
                                placeholder="Contoh: 350"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="createForm.errors.estimated_weight_kg" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.estimated_weight_kg }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Harga Hewan (Rp • Privat)</label>
                            <input
                                v-model="createForm.price_amount"
                                type="number"
                                min="0"
                                placeholder="Contoh: 21000000"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="createForm.errors.price_amount" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.price_amount }}</p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Sembelih (opsional)</label>
                            <input
                                v-model="createForm.slaughter_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                            <p v-if="createForm.errors.slaughter_date" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.slaughter_date }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status *</label>
                            <select v-model="createForm.status" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                                <option v-for="s in animalStatuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                            <p v-if="createForm.errors.status" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.status }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Catatan Internal (Privat Pengurus)</label>
                        <textarea
                            v-model="createForm.notes"
                            rows="2"
                            placeholder="Supplier, lokasi kandang, atau catatan teknis..."
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="createForm.errors.notes" class="mt-1 text-xs text-[#B91C1C]">{{ createForm.errors.notes }}</p>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[#E7E5E4] pt-4">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                            @click="closeCreateModal"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="btn-emerald min-h-10 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                        >
                            {{ createForm.processing ? 'Menyimpan...' : 'Simpan & Lanjut Peserta' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>