<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Download,
    Eye,
    FilePlus2,
    FileText,
    FolderArchive,
    Lock,
    Paperclip,
    RotateCcw,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime } from '@/lib/format';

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

interface LetterItem {
    id: number;
    period_id: number | null;
    year: number;
    sequence_no: number;
    letter_number: string;
    letter_type: string;
    recipient: string;
    subject: string;
    payload: Record<string, any> | null;
    file_path: string | null;
    created_at: string;
    creator: { id: number; name: string } | null;
    period: { id: number; name: string } | null;
}

interface NumberPreview {
    year: number;
    sequence_no: number;
    letter_type: string;
    letter_number: string;
}

const props = defineProps<{
    letters: {
        data: LetterItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    periods: PeriodOption[];
    preview: NumberPreview;
    letterFormat: {
        template?: string;
        reset_scope?: string;
    } | null;
    availableYears: number[];
    availableTypes: string[];
    filters: {
        year: number | null;
        letter_type: string;
        search: string;
    };
    canCreate: boolean;
}>();

const activeTab = ref<'create' | 'archive'>(
    props.canCreate && !props.filters.search && !props.filters.year && !props.filters.letter_type
        ? 'create'
        : 'archive',
);

const typePresets = [
    { code: 'UND', label: 'Undangan' },
    { code: 'SK', label: 'Surat Keputusan' },
    { code: 'PNJ', label: 'Peminjaman' },
    { code: 'PBR', label: 'Pemberitahuan' },
    { code: 'PRM', label: 'Permohonan' },
];

const defaultPeriodId = props.periods.find((p) => p.is_active)?.id ?? null;

const form = useForm({
    period_id: defaultPeriodId as number | null,
    letter_type: props.preview?.letter_type || 'UND',
    recipient: '',
    subject: '',
    payload: {
        tanggal: '',
        waktu: '',
        tempat: 'Masjid Ar-Ridlo',
        agenda: '',
        catatan: '',
    },
    file: null as File | null,
});

const livePreview = ref<NumberPreview>(props.preview);
const previewLoading = ref(false);
const previewError = ref('');
const fileInputRef = ref<HTMLInputElement | null>(null);
let previewTimer: ReturnType<typeof setTimeout> | null = null;

const fetchPreview = async (rawType: string) => {
    const clean = rawType.trim().toUpperCase();
    if (!clean) return;
    previewLoading.value = true;
    previewError.value = '';
    try {
        const res = await fetch(`/surat/preview-number?letter_type=${encodeURIComponent(clean)}`, {
            headers: { Accept: 'application/json' },
        });
        const json = await res.json();
        if (!res.ok) {
            previewError.value = json.message || 'Gagal memuat pratinjau nomor surat.';
            return;
        }
        livePreview.value = json;
    } catch {
        previewError.value = 'Tidak dapat terhubung ke server untuk pratinjau nomor.';
    } finally {
        previewLoading.value = false;
    }
};

watch(
    () => form.letter_type,
    (val) => {
        if (!props.canCreate) return;
        if (previewTimer) clearTimeout(previewTimer);
        previewTimer = setTimeout(() => {
            fetchPreview(val);
        }, 300);
    },
);

onUnmounted(() => {
    if (previewTimer) clearTimeout(previewTimer);
});

const selectPresetType = (code: string) => {
    form.letter_type = code;
};

const onFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.file = input.files?.[0] ?? null;
};

const clearFile = () => {
    form.file = null;
    if (fileInputRef.value) fileInputRef.value.value = '';
};

const submitLetter = () => {
    const cleanedPayload: Record<string, string> = {};
    Object.entries(form.payload).forEach(([k, v]) => {
        if (typeof v === 'string' && v.trim() !== '') {
            cleanedPayload[k] = v.trim();
        }
    });

    form.transform((data) => ({
        ...data,
        letter_type: data.letter_type.trim().toUpperCase(),
        payload: Object.keys(cleanedPayload).length > 0 ? cleanedPayload : null,
    })).post('/surat', {
        forceFormData: true,
        preserveScroll: true,
    });
};

// Filter arsip
const filterYear = ref(props.filters.year ? String(props.filters.year) : '');
const filterType = ref(props.filters.letter_type || '');
const filterSearch = ref(props.filters.search || '');

const applyFilters = () => {
    activeTab.value = 'archive';
    router.get(
        '/surat',
        {
            year: filterYear.value || undefined,
            letter_type: filterType.value || undefined,
            search: filterSearch.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    filterYear.value = '';
    filterType.value = '';
    filterSearch.value = '';
    router.get('/surat', {}, { preserveState: true, preserveScroll: true, replace: true });
};

const resetScopeText = computed(() =>
    props.letterFormat?.reset_scope === 'year_type'
        ? 'Reset tiap tahun per jenis surat'
        : 'Satu urutan gabungan per tahun',
);

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <StaffLayout title="Administrasi Surat">
        <Head title="Administrasi Surat — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <!-- Header & Tab Switcher -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">
                        Administrasi Surat
                    </h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        Penomoran otomatis anti-bentrok dan arsip PDF internal pengurus.
                    </p>
                </div>

                <div class="inline-flex w-fit rounded-xl border border-[#E7E5E4] bg-white p-1">
                    <button
                        v-if="canCreate"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition"
                        :class="
                            activeTab === 'create'
                                ? 'bg-[#ECFDF5] text-[#065F46]'
                                : 'text-[#57534E] hover:text-[#1C1917]'
                        "
                        @click="activeTab = 'create'"
                    >
                        <FilePlus2 class="h-4 w-4" />
                        Buat Surat
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition"
                        :class="
                            activeTab === 'archive'
                                ? 'bg-[#ECFDF5] text-[#065F46]'
                                : 'text-[#57534E] hover:text-[#1C1917]'
                        "
                        @click="activeTab = 'archive'"
                    >
                        <FolderArchive class="h-4 w-4" />
                        Arsip ({{ letters.total }})
                    </button>
                </div>
            </div>

            <!-- TAB 1: BUAT SURAT -->
            <div v-if="activeTab === 'create' && canCreate" class="grid gap-6 lg:grid-cols-12">
                <form
                    class="space-y-5 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6 lg:col-span-7"
                    @submit.prevent="submitLetter"
                >
                    <div class="space-y-3">
                        <label class="block text-xs font-bold tracking-wide text-[#57534E] uppercase">
                            Jenis Surat
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="preset in typePresets"
                                :key="preset.code"
                                type="button"
                                class="rounded-xl border px-3 py-1.5 text-xs font-bold transition"
                                :class="
                                    form.letter_type.toUpperCase() === preset.code
                                        ? 'border-[#065F46] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-[#E7E5E4] bg-[#FAFAF9] text-[#57534E] hover:border-[#065F46]/40'
                                "
                                @click="selectPresetType(preset.code)"
                            >
                                {{ preset.code }} • {{ preset.label }}
                            </button>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                    Kode Jenis (bisa kustom)
                                </label>
                                <input
                                    v-model="form.letter_type"
                                    type="text"
                                    maxlength="20"
                                    placeholder="UND"
                                    class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm font-bold tracking-wide uppercase focus:border-[#065F46] focus:bg-white focus:outline-none"
                                    required
                                />
                                <p v-if="form.errors.letter_type" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                    {{ form.errors.letter_type }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                    Periode Terkait (opsional)
                                </label>
                                <select
                                    v-model="form.period_id"
                                    class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                                >
                                    <option :value="null">Tanpa periode khusus</option>
                                    <option v-for="p in periods" :key="p.id" :value="p.id">
                                        {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                                    </option>
                                </select>
                                <p v-if="form.errors.period_id" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                    {{ form.errors.period_id }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                Tujuan / Penerima <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input
                                v-model="form.recipient"
                                type="text"
                                maxlength="200"
                                placeholder="Contoh: Pengurus Takmir Masjid Ar-Ridlo"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                                required
                            />
                            <p v-if="form.errors.recipient" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                {{ form.errors.recipient }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                Perihal Surat <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input
                                v-model="form.subject"
                                type="text"
                                maxlength="255"
                                placeholder="Contoh: Undangan Rapat Persiapan Ramadan 1448 H"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                                required
                            />
                            <p v-if="form.errors.subject" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                {{ form.errors.subject }}
                            </p>
                        </div>
                    </div>

                    <!-- Dynamic Payload -->
                    <div class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                        <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">
                            Detail Acara / Isi Ringkas (Opsional)
                        </p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#57534E]">Hari / Tanggal</label>
                                <input
                                    v-model="form.payload.tanggal"
                                    type="text"
                                    placeholder="Sabtu, 16 Januari 2027"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#57534E]">Waktu / Jam</label>
                                <input
                                    v-model="form.payload.waktu"
                                    type="text"
                                    placeholder="19.30 WIB – selesai"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Tempat</label>
                            <input
                                v-model="form.payload.tempat"
                                type="text"
                                placeholder="Serambi Masjid Ar-Ridlo"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Agenda / Keperluan</label>
                            <textarea
                                v-model="form.payload.agenda"
                                rows="3"
                                placeholder="Tuliskan agenda rapat atau poin utama surat..."
                                class="w-full rounded-xl border border-[#E7E5E4] bg-white p-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Catatan Tambahan</label>
                            <input
                                v-model="form.payload.catatan"
                                type="text"
                                placeholder="Mohon hadir tepat waktu."
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                    </div>

                    <!-- Optional PDF Upload -->
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-[#57534E]">
                            Unggah File PDF Surat (opsional, maks. 5 MB)
                        </label>
                        <div class="flex flex-wrap items-center gap-3">
                            <label
                                class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                            >
                                <Paperclip class="h-4 w-4 text-[#065F46]" />
                                Pilih PDF
                                <input
                                    ref="fileInputRef"
                                    type="file"
                                    accept="application/pdf,.pdf"
                                    class="hidden"
                                    @change="onFileChange"
                                />
                            </label>
                            <div
                                v-if="form.file"
                                class="inline-flex items-center gap-2 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1 text-xs font-semibold text-[#065F46]"
                            >
                                <span class="max-w-[200px] truncate">{{ form.file.name }}</span>
                                <button type="button" @click="clearFile">
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <span v-else class="text-xs text-[#78716C]">Bisa menyusul dari halaman detail surat.</span>
                        </div>
                        <p v-if="form.errors.file" class="text-xs font-medium text-[#B91C1C]">
                            {{ form.errors.file }}
                        </p>
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn-emerald inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold shadow-sm transition disabled:opacity-60"
                        >
                            <Lock class="h-4 w-4" />
                            {{ form.processing ? 'Menerbitkan Nomor...' : 'Buat & Kunci Nomor Surat' }}
                        </button>
                    </div>
                </form>

                <!-- Live Preview Column -->
                <div class="space-y-4 lg:col-span-5">
                    <div class="overflow-hidden rounded-2xl border border-[#A7F3D0] bg-white shadow-sm">
                        <div class="bg-accent-strip h-1.5 w-full" />
                        <div class="bg-[#ECFDF5]/60 p-5">
                            <p class="text-[11px] font-bold tracking-wider text-[#065F46] uppercase">
                                Nomor Surat Otomatis Berikutnya
                            </p>
                            <p class="mt-2 text-2xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                                {{ previewLoading ? 'Memuat...' : livePreview.letter_number }}
                            </p>
                            <p v-if="previewError" class="mt-1.5 text-xs font-medium text-[#B91C1C]">
                                {{ previewError }}
                            </p>
                            <p class="mt-2 text-xs text-[#57534E]">
                                {{ resetScopeText }} • Nomor final dikunci atomik saat disimpan.
                            </p>
                        </div>
                    </div>

                    <!-- Mini Letter Preview Sheet -->
                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                        <p class="mb-3 text-[11px] font-bold tracking-wider text-[#78716C] uppercase">
                            Pratinjau Ringkas Surat
                        </p>
                        <div class="space-y-3 rounded-xl border border-dashed border-[#D6D3D1] bg-[#FAFAF9] p-4 text-xs leading-relaxed text-[#1C1917]">
                            <div class="border-b border-[#E7E5E4] pb-2.5 text-center">
                                <p class="font-extrabold tracking-wide text-[#065F46] uppercase">
                                    Remas Ar-Ridlo • Masjid Ar-Ridlo
                                </p>
                            </div>
                            <dl class="space-y-1">
                                <div class="flex gap-2">
                                    <dt class="w-16 shrink-0 text-[#57534E]">Nomor</dt>
                                    <dd class="font-bold tabular-nums">: {{ livePreview.letter_number }}</dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="w-16 shrink-0 text-[#57534E]">Perihal</dt>
                                    <dd class="font-semibold">: {{ form.subject || '—' }}</dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="w-16 shrink-0 text-[#57534E]">Kepada</dt>
                                    <dd>: {{ form.recipient || '—' }}</dd>
                                </div>
                            </dl>
                            <div
                                v-if="form.payload.tanggal || form.payload.waktu || form.payload.tempat"
                                class="rounded-lg border border-[#E7E5E4] bg-white p-3 space-y-1"
                            >
                                <p v-if="form.payload.tanggal"><strong>Hari/Tgl:</strong> {{ form.payload.tanggal }}</p>
                                <p v-if="form.payload.waktu"><strong>Waktu:</strong> {{ form.payload.waktu }}</p>
                                <p v-if="form.payload.tempat"><strong>Tempat:</strong> {{ form.payload.tempat }}</p>
                            </div>
                            <p v-if="form.payload.agenda" class="whitespace-pre-line text-[#44403C]">
                                {{ form.payload.agenda }}
                            </p>
                            <p v-if="form.payload.catatan" class="italic text-[#57534E]">
                                Catatan: {{ form.payload.catatan }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: ARSIP SURAT -->
            <div v-else class="space-y-4">
                <!-- Filter Bar -->
                <form
                    class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative sm:col-span-5">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                        <input
                            v-model="filterSearch"
                            type="text"
                            placeholder="Cari nomor, tujuan, atau perihal..."
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="filterYear"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                    >
                        <option value="">Semua Tahun</option>
                        <option v-for="y in availableYears" :key="y" :value="String(y)">{{ y }}</option>
                    </select>

                    <select
                        v-model="filterType"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                    >
                        <option value="">Semua Jenis</option>
                        <option v-for="t in availableTypes" :key="t" :value="t">{{ t }}</option>
                    </select>

                    <div class="flex gap-2 sm:col-span-3">
                        <button
                            type="submit"
                            class="btn-emerald min-h-10 flex-1 rounded-xl px-4 text-xs font-bold"
                        >
                            Terapkan
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E7E5E4] px-3 text-[#57534E] hover:bg-[#F5F5F4]"
                            aria-label="Reset filter"
                            @click="resetFilters"
                        >
                            <RotateCcw class="h-4 w-4" />
                        </button>
                    </div>
                </form>

                <!-- Table / Empty State -->
                <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <div v-if="letters.data.length === 0" class="px-6 py-12 text-center">
                        <FileText class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                        <p class="text-sm font-semibold text-[#57534E]">Belum ada arsip surat yang cocok.</p>
                    </div>

                    <template v-else>
                        <!-- Desktop -->
                        <div class="hidden overflow-x-auto md:block">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                                    <tr>
                                        <th class="px-5 py-3">Nomor Surat</th>
                                        <th class="px-5 py-3">Jenis</th>
                                        <th class="px-5 py-3">Tujuan &amp; Perihal</th>
                                        <th class="px-5 py-3">Dibuat</th>
                                        <th class="px-5 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7E5E4]">
                                    <tr v-for="item in letters.data" :key="item.id" class="hover:bg-[#FAFAF9]/70">
                                        <td class="px-5 py-3.5 font-extrabold text-[#065F46] tabular-nums whitespace-nowrap">
                                            {{ item.letter_number }}
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2.5 py-0.5 text-xs font-bold text-[#44403C]">
                                                {{ item.letter_type }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <p class="font-semibold text-[#1C1917]">{{ item.subject }}</p>
                                            <p class="text-xs text-[#57534E]">Kepada: {{ item.recipient }}</p>
                                        </td>
                                        <td class="px-5 py-3.5 text-xs text-[#57534E] whitespace-nowrap tabular-nums">
                                            <p>{{ formatDateTime(item.created_at) }}</p>
                                            <p v-if="item.creator" class="text-[#78716C]">oleh {{ item.creator.name }}</p>
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a
                                                    v-if="item.file_path"
                                                    :href="`/surat/${item.id}/download`"
                                                    class="inline-flex h-9 items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                                                    title="Unduh PDF"
                                                >
                                                    <Download class="h-3.5 w-3.5" />
                                                    PDF
                                                </a>
                                                <Link
                                                    :href="`/surat/${item.id}`"
                                                    class="inline-flex h-9 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-2.5 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                                                >
                                                    <Eye class="h-3.5 w-3.5" />
                                                    Detail
                                                </Link>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile -->
                        <div class="divide-y divide-[#E7E5E4] md:hidden">
                            <div v-for="item in letters.data" :key="item.id" class="space-y-2 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-extrabold text-[#065F46] tabular-nums">
                                        {{ item.letter_number }}
                                    </p>
                                    <span class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2 py-0.5 text-[11px] font-bold text-[#44403C]">
                                        {{ item.letter_type }}
                                    </span>
                                </div>
                                <p class="text-sm font-bold text-[#1C1917]">{{ item.subject }}</p>
                                <p class="text-xs text-[#57534E]">Kepada: {{ item.recipient }}</p>
                                <div class="flex items-center justify-between pt-1">
                                    <span class="text-[11px] text-[#78716C] tabular-nums">
                                        {{ formatDateTime(item.created_at) }}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <a
                                            v-if="item.file_path"
                                            :href="`/surat/${item.id}/download`"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46]"
                                        >
                                            <Download class="h-3.5 w-3.5" /> PDF
                                        </a>
                                        <Link
                                            :href="`/surat/${item.id}`"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#E7E5E4] px-2.5 py-1 text-xs font-semibold text-[#1C1917]"
                                        >
                                            Detail
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="letters.links.length > 3"
                            class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] bg-[#FAFAF9] px-5 py-3 text-xs"
                        >
                            <p class="text-[#57534E] tabular-nums">
                                Menampilkan {{ letters.from ?? 0 }}–{{ letters.to ?? 0 }} dari {{ letters.total }} surat
                            </p>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="(link, i) in letters.links" :key="i">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        preserve-scroll
                                        class="rounded-lg border px-2.5 py-1 font-semibold transition"
                                        :class="
                                            link.active
                                                ? 'border-[#065F46] bg-[#065F46] text-white'
                                                : 'border-[#E7E5E4] bg-white text-[#57534E] hover:bg-[#F5F5F4]'
                                        "
                                    >
                                        {{ cleanPageLabel(link.label) }}
                                    </Link>
                                    <span
                                        v-else
                                        class="rounded-lg border border-[#E7E5E4] bg-white px-2.5 py-1 text-[#A8A29E]"
                                    >
                                        {{ cleanPageLabel(link.label) }}
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>