<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CalendarRange,
    CheckCircle2,
    Pencil,
    Plus,
    Trash2,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDate, formatKg, formatRupiah } from '@/lib/format';

interface PeriodItem {
    id: number;
    name: string;
    type: string;
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
    settings: {
        beras_per_jiwa_kg?: number;
        uang_per_jiwa?: number;
        fidyah_per_hari?: number;
    } | null;
    zakat_transactions_count: number;
    takjil_donations_count: number;
    qurban_animals_count?: number;
    letters_count: number;
    events_count: number;
}

const props = defineProps<{
    periods: PeriodItem[];
    periodTypes: Array<{ value: string; label: string }>;
    canManage: boolean;
}>();

const typeLabel = (val: string) => props.periodTypes.find((t) => t.value === val)?.label ?? val;
const toDateInput = (val: string | null) => (val ? String(val).slice(0, 10) : '');

const modalOpen = ref(false);
const editingItem = ref<PeriodItem | null>(null);

const form = useForm({
    name: '',
    type: props.periodTypes[0]?.value ?? 'ramadan',
    start_date: '',
    end_date: '',
    is_active: false,
    settings: {
        beras_per_jiwa_kg: 2.5,
        uang_per_jiwa: 45000,
        fidyah_per_hari: 30000,
    },
});

const openCreate = () => {
    editingItem.value = null;
    form.reset();
    form.type = props.periodTypes[0]?.value ?? 'ramadan';
    form.is_active = props.periods.length === 0;
    form.settings = {
        beras_per_jiwa_kg: 2.5,
        uang_per_jiwa: 45000,
        fidyah_per_hari: 30000,
    };
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (item: PeriodItem) => {
    editingItem.value = item;
    form.name = item.name;
    form.type = item.type;
    form.start_date = toDateInput(item.start_date);
    form.end_date = toDateInput(item.end_date);
    form.is_active = item.is_active;
    form.settings = {
        beras_per_jiwa_kg: Number(item.settings?.beras_per_jiwa_kg ?? 2.5),
        uang_per_jiwa: Number(item.settings?.uang_per_jiwa ?? 45000),
        fidyah_per_hari: Number(item.settings?.fidyah_per_hari ?? 30000),
    };
    form.clearErrors();
    modalOpen.value = true;
};

const submitForm = () => {
    const cleanTransform = (data: ReturnType<typeof form.data>) => ({
        ...data,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
        settings: data.type === 'ramadan' ? data.settings : null,
    });

    if (editingItem.value) {
        form.transform(cleanTransform).put(`/periode/${editingItem.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.transform(cleanTransform).post('/periode', {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const activatePeriod = (item: PeriodItem) => {
    router.post(`/periode/${item.id}/activate`, {}, { preserveScroll: true });
};

const canDeletePeriod = (item: PeriodItem) => {
    if (item.is_active) return false;
    const total =
        item.zakat_transactions_count +
        item.takjil_donations_count +
        item.letters_count +
        item.events_count +
        (item.qurban_animals_count ?? 0);
    return total === 0;
};

const deletePeriod = (item: PeriodItem) => {
    if (!confirm(`Yakin ingin menghapus periode "${item.name}"? Tindakan ini tidak dapat dibatalkan.`)) {
        return;
    }
    router.delete(`/periode/${item.id}`, { preserveScroll: true });
};
</script>

<template>
    <StaffLayout title="Periode Kegiatan">
        <Head title="Periode Kegiatan — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Periode Kegiatan</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        Atur periode aktif (Ramadan atau Idul Adha) beserta nominal standar zakat untuk periode Ramadan.
                    </p>
                </div>
                <button
                    v-if="canManage"
                    type="button"
                    class="btn-emerald inline-flex min-h-11 w-fit items-center gap-2 rounded-xl px-4 text-sm font-bold shadow-sm"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Periode
                </button>
            </div>

            <div
                v-if="periods.length === 0"
                class="rounded-2xl border border-[#E7E5E4] bg-white px-6 py-12 text-center"
            >
                <CalendarRange class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                <p class="text-sm font-semibold text-[#57534E]">Belum ada periode yang terdaftar.</p>
            </div>

            <div v-else class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="item in periods"
                    :key="item.id"
                    class="flex flex-col justify-between gap-4 rounded-2xl border bg-white p-5"
                    :class="item.is_active ? 'border-[#065F46] ring-1 ring-[#065F46]/20' : 'border-[#E7E5E4]'"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-[#B45309] uppercase">{{ typeLabel(item.type) }}</p>
                                <h3 class="text-lg font-extrabold text-[#1C1917]">{{ item.name }}</h3>
                                <p v-if="item.start_date || item.end_date" class="text-xs text-[#57534E] tabular-nums">
                                    {{ formatDate(item.start_date) }} – {{ formatDate(item.end_date) }}
                                </p>
                            </div>
                            <span
                                v-if="item.is_active"
                                class="inline-flex items-center gap-1 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-bold text-[#065F46]"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" /> Aktif
                            </span>
                        </div>

                        <!-- Standards (Khusus Ramadan) -->
                        <div
                            v-if="item.type === 'ramadan'"
                            class="grid grid-cols-3 gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-center text-xs"
                        >
                            <div>
                                <p class="text-[10px] font-bold text-[#78716C] uppercase">Beras/Jiwa</p>
                                <p class="mt-0.5 font-extrabold text-[#B45309] tabular-nums">
                                    {{ formatKg(item.settings?.beras_per_jiwa_kg ?? 0) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-[#78716C] uppercase">Uang/Jiwa</p>
                                <p class="mt-0.5 font-extrabold text-[#065F46] tabular-nums">
                                    {{ formatRupiah(item.settings?.uang_per_jiwa ?? 0) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-[#78716C] uppercase">Fidyah/Hari</p>
                                <p class="mt-0.5 font-extrabold text-[#1C1917] tabular-nums">
                                    {{ formatRupiah(item.settings?.fidyah_per_hari ?? 0) }}
                                </p>
                            </div>
                        </div>

                        <!-- Info Khusus Idul Adha -->
                        <div
                            v-else
                            class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#065F46]"
                        >
                            Jenis hewan, harga, dan kuota slot patungan diatur per ekor di menu <strong>Qurban</strong>.
                        </div>

                        <!-- Counters -->
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-[#57534E] tabular-nums">
                            <span><strong>{{ item.zakat_transactions_count }}</strong> zakat</span>
                            <span><strong>{{ item.takjil_donations_count }}</strong> takjil</span>
                            <span v-if="item.qurban_animals_count !== undefined"><strong>{{ item.qurban_animals_count }}</strong> qurban</span>
                            <span><strong>{{ item.letters_count }}</strong> surat</span>
                            <span><strong>{{ item.events_count }}</strong> event</span>
                        </div>
                    </div>

                    <div v-if="canManage" class="flex flex-wrap items-center justify-end gap-2 border-t border-[#E7E5E4] pt-3">
                        <button
                            v-if="!item.is_active"
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-3 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                            @click="activatePeriod(item)"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" /> Jadikan Aktif
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                            @click="openEdit(item)"
                        >
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </button>
                        <button
                            v-if="!item.is_active"
                            type="button"
                            :disabled="!canDeletePeriod(item)"
                            :title="canDeletePeriod(item) ? 'Hapus periode ini' : 'Periode masih memiliki data terkait'"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="deletePeriod(item)"
                        >
                            <Trash2 class="h-3.5 w-3.5" /> Hapus
                        </button>
                    </div>
                </article>
            </div>
        </div>

        <!-- Modal Create/Edit -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="modalOpen = false" />
            <div class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">
                        {{ editingItem ? 'Edit Periode' : 'Tambah Periode Baru' }}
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
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Periode *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            :placeholder="form.type === 'idul_adha' ? 'Contoh: Idul Adha 1448 H / 2027' : 'Contoh: Ramadan 1448 H / 2027'"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tipe Periode *</label>
                        <select
                            v-model="form.type"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                        >
                            <option v-for="t in periodTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                        </select>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Mulai</label>
                            <input
                                v-model="form.start_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Selesai</label>
                            <input
                                v-model="form.end_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                            <p v-if="form.errors.end_date" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.end_date }}</p>
                        </div>
                    </div>

                    <!-- Standar Nominal Khusus Ramadan -->
                    <div
                        v-if="form.type === 'ramadan'"
                        class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                    >
                        <p class="text-xs font-bold text-[#065F46] uppercase">Standar Nominal Periode</p>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-[#57534E]">Beras/Jiwa (kg)</label>
                                <input
                                    v-model.number="form.settings.beras_per_jiwa_kg"
                                    type="number"
                                    step="0.01"
                                    min="0.1"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-[#57534E]">Uang/Jiwa (Rp)</label>
                                <input
                                    v-model.number="form.settings.uang_per_jiwa"
                                    type="number"
                                    step="500"
                                    min="1000"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-[#57534E]">Fidyah/Hari (Rp)</label>
                                <input
                                    v-model.number="form.settings.fidyah_per_hari"
                                    type="number"
                                    step="500"
                                    min="1000"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Info Khusus Idul Adha -->
                    <div
                        v-else
                        class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-4 text-xs text-[#065F46]"
                    >
                        Periode <strong>Idul Adha</strong> tidak menggunakan standar zakat fitrah atau fidyah.
                        Jenis hewan, harga, dan kuota slot patungan diatur per ekor di menu <strong>Qurban</strong>.
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-[#1C1917]">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 rounded accent-[#065F46]"
                        />
                        Aktifkan periode ini sekarang
                    </label>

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
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Periode' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>