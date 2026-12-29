<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowDown,
    ArrowUp,
    CalendarDays,
    Image as ImageIcon,
    Layers,
    MapPin,
    Plus,
    Save,
    Trash2,
    User,
} from 'lucide-vue-next';
import { ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { eventCategoryLabel, formatDate } from '@/lib/format';

interface PeriodOption {
    id: number;
    name: string;
    is_active: boolean;
}

interface SessionItem {
    id?: number;
    title: string;
    session_date: string | null;
    start_time: string | null;
    end_time: string | null;
    location: string | null;
    speaker_name: string | null;
    description: string | null;
    sort_order?: number;
}

interface EventDetail {
    id: number;
    period_id: number | null;
    title: string;
    slug: string;
    event_category: string;
    description: string | null;
    start_date: string;
    end_date: string | null;
    location: string | null;
    poster_path: string | null;
    status: string;
    period: { id: number; name: string } | null;
    creator: { id: number; name: string } | null;
    sessions: SessionItem[];
}

const props = defineProps<{
    event: EventDetail;
    periods: PeriodOption[];
    canUpdate: boolean;
    canDelete: boolean;
}>();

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

const toDateInput = (val: string | null) => (val ? String(val).slice(0, 10) : '');
const toTimeInput = (val: string | null) => (val ? String(val).slice(0, 5) : '');

const form = useForm({
    period_id: props.event.period_id as number | null,
    title: props.event.title,
    event_category: props.event.event_category,
    description: props.event.description ?? '',
    start_date: toDateInput(props.event.start_date),
    end_date: toDateInput(props.event.end_date),
    location: props.event.location ?? '',
    status: props.event.status,
    poster: null as File | null,
    sessions: props.event.sessions.map((s) => ({
        title: s.title,
        session_date: toDateInput(s.session_date),
        start_time: toTimeInput(s.start_time),
        end_time: toTimeInput(s.end_time),
        location: s.location ?? '',
        speaker_name: s.speaker_name ?? '',
        description: s.description ?? '',
    })),
});

const posterInputRef = ref<HTMLInputElement | null>(null);
const deleteOpen = ref(false);

const onPosterChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.poster = input.files?.[0] ?? null;
};

const addSession = () => {
    form.sessions.push({
        title: '',
        session_date: form.start_date || '',
        start_time: '',
        end_time: '',
        location: form.location || '',
        speaker_name: '',
        description: '',
    });
};

const removeSession = (index: number) => {
    form.sessions.splice(index, 1);
};

const moveSession = (index: number, delta: number) => {
    const target = index + delta;
    if (target < 0 || target >= form.sessions.length) return;
    const [moved] = form.sessions.splice(index, 1);
    form.sessions.splice(target, 0, moved);
};

const submitUpdate = () => {
    const url = `/event/${props.event.id}`;
    const normalizedSessions = form.sessions.map((s) => ({
        title: s.title.trim(),
        session_date: s.session_date || null,
        start_time: s.start_time ? s.start_time.slice(0, 5) : null,
        end_time: s.end_time ? s.end_time.slice(0, 5) : null,
        location: s.location?.trim() || null,
        speaker_name: s.speaker_name?.trim() || null,
        description: s.description?.trim() || null,
    }));

    if (form.poster) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
            sessions: normalizedSessions,
        })).post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.poster = null;
                if (posterInputRef.value) posterInputRef.value.value = '';
            },
        });
    } else {
        form.transform((data) => ({
            period_id: data.period_id,
            title: data.title,
            event_category: data.event_category,
            description: data.description,
            start_date: data.start_date,
            end_date: data.end_date || null,
            location: data.location,
            status: data.status,
            sessions: normalizedSessions,
        })).put(url, {
            preserveScroll: true,
        });
    }
};

const confirmDelete = () => {
    router.delete(`/event/${props.event.id}`, {
        onFinish: () => {
            deleteOpen.value = false;
        },
    });
};

const sessionError = (index: number, field: string) => {
    return (form.errors as Record<string, string>)[`sessions.${index}.${field}`];
};
</script>

<template>
    <StaffLayout :title="event.title">
        <Head :title="`${event.title} — Remas Ar-Ridlo`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/event"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Daftar Event
                </Link>
                <div class="flex items-center gap-2">
                    <StatusBadge :value="event.status" />
                    <button
                        v-if="canDelete"
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-bold text-[#B91C1C]"
                        @click="deleteOpen = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Arsipkan Event
                    </button>
                </div>
            </div>

            <!-- Read-only View (Pengawas) -->
            <template v-if="!canUpdate">
                <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <img
                        v-if="event.poster_path"
                        :src="`/storage/${event.poster_path}`"
                        :alt="event.title"
                        class="max-h-72 w-full object-cover"
                    />
                    <div class="space-y-4 p-6">
                        <span class="text-xs font-extrabold text-[#B45309] uppercase">
                            {{ eventCategoryLabel(event.event_category) }}
                        </span>
                        <h2 class="text-2xl font-extrabold text-[#1C1917]">{{ event.title }}</h2>
                        <div class="flex flex-wrap gap-4 text-sm text-[#57534E]">
                            <span class="inline-flex items-center gap-1.5 tabular-nums">
                                <CalendarDays class="h-4 w-4 text-[#065F46]" />
                                {{ formatDate(event.start_date) }}
                                <template v-if="event.end_date">– {{ formatDate(event.end_date) }}</template>
                            </span>
                            <span v-if="event.location" class="inline-flex items-center gap-1.5">
                                <MapPin class="h-4 w-4 text-[#78716C]" /> {{ event.location }}
                            </span>
                        </div>
                        <p v-if="event.description" class="whitespace-pre-line text-sm leading-relaxed text-[#44403C]">
                            {{ event.description }}
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-[#E7E5E4] bg-white p-6">
                    <h3 class="mb-4 flex items-center gap-2 text-base font-bold text-[#1C1917]">
                        <Layers class="h-5 w-5 text-[#065F46]" />
                        Rundown Sesi ({{ event.sessions.length }})
                    </h3>
                    <p v-if="event.sessions.length === 0" class="text-sm text-[#78716C]">
                        Belum ada sesi ditambahkan untuk event ini.
                    </p>
                    <div v-else class="space-y-3">
                        <div
                            v-for="(s, idx) in event.sessions"
                            :key="s.id ?? idx"
                            class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                        >
                            <p class="text-sm font-bold text-[#1C1917]">{{ idx + 1 }}. {{ s.title }}</p>
                            <p class="mt-1 text-xs text-[#57534E] tabular-nums">
                                <span v-if="s.session_date">{{ formatDate(s.session_date) }}</span>
                                <span v-if="s.start_time"> • {{ s.start_time.slice(0, 5) }}</span>
                                <span v-if="s.end_time">–{{ s.end_time.slice(0, 5) }}</span>
                                <span v-if="s.location"> • {{ s.location }}</span>
                            </p>
                            <p v-if="s.speaker_name" class="mt-1 flex items-center gap-1 text-xs text-[#065F46]">
                                <User class="h-3.5 w-3.5" /> {{ s.speaker_name }}
                            </p>
                            <p v-if="s.description" class="mt-1 text-xs text-[#44403C]">{{ s.description }}</p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Edit Form (Operator / System Admin) -->
            <form v-else class="space-y-6" @submit.prevent="submitUpdate">
                <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <h3 class="mb-4 text-base font-extrabold text-[#1C1917]">Informasi Utama Event</h3>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Judul Event *</label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm font-semibold focus:border-[#065F46] focus:bg-white focus:outline-none"
                            />
                            <p v-if="form.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.title }}</p>
                        </div>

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

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Deskripsi</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-4 sm:col-span-2">
                            <img
                                v-if="event.poster_path"
                                :src="`/storage/${event.poster_path}`"
                                :alt="event.title"
                                class="h-16 w-24 rounded-lg border border-[#E7E5E4] object-cover"
                            />
                            <div>
                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-xs font-semibold hover:bg-[#F5F5F4]">
                                    <ImageIcon class="h-4 w-4 text-[#065F46]" />
                                    {{ form.poster ? form.poster.name : 'Ganti Poster (maks. 2 MB)' }}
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
                        </div>
                    </div>
                </div>

                <!-- Dynamic Sessions Builder -->
                <div class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="flex items-center gap-2 text-base font-extrabold text-[#1C1917]">
                                <Layers class="h-5 w-5 text-[#065F46]" />
                                Rundown / Sesi Event ({{ form.sessions.length }})
                            </h3>
                            <p class="text-xs text-[#57534E]">Urutan sesi mengikuti posisi dari atas ke bawah.</p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                            @click="addSession"
                        >
                            <Plus class="h-4 w-4" /> Tambah Sesi
                        </button>
                    </div>

                    <div
                        v-if="form.sessions.length === 0"
                        class="rounded-xl border border-dashed border-[#D6D3D1] bg-[#FAFAF9] px-4 py-8 text-center text-xs font-medium text-[#78716C]"
                    >
                        Belum ada sesi. Klik "Tambah Sesi" jika event ini memiliki jadwal berurutan.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="(session, idx) in form.sessions"
                            :key="idx"
                            class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#065F46] uppercase">Sesi #{{ idx + 1 }}</span>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        :disabled="idx === 0"
                                        class="rounded-lg border border-[#E7E5E4] bg-white p-1.5 text-[#57534E] disabled:opacity-40"
                                        title="Geser ke atas"
                                        @click="moveSession(idx, -1)"
                                    >
                                        <ArrowUp class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="idx === form.sessions.length - 1"
                                        class="rounded-lg border border-[#E7E5E4] bg-white p-1.5 text-[#57534E] disabled:opacity-40"
                                        title="Geser ke bawah"
                                        @click="moveSession(idx, 1)"
                                    >
                                        <ArrowDown class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C]"
                                        title="Hapus sesi"
                                        @click="removeSession(idx)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-6">
                                <div class="sm:col-span-6">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Nama Sesi *</label>
                                    <input
                                        v-model="session.title"
                                        type="text"
                                        required
                                        placeholder="Contoh: Kajian Nuzulul Qur'an"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                    <p v-if="sessionError(idx, 'title')" class="mt-1 text-xs text-[#B91C1C]">
                                        {{ sessionError(idx, 'title') }}
                                    </p>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Tanggal</label>
                                    <input
                                        v-model="session.session_date"
                                        type="date"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Mulai</label>
                                    <input
                                        v-model="session.start_time"
                                        type="time"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Selesai</label>
                                    <input
                                        v-model="session.end_time"
                                        type="time"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Pemateri / PIC</label>
                                    <input
                                        v-model="session.speaker_name"
                                        type="text"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Lokasi</label>
                                    <input
                                        v-model="session.location"
                                        type="text"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                </div>
                                <div class="sm:col-span-6">
                                    <label class="mb-1 block text-xs font-medium text-[#57534E]">Keterangan Singkat</label>
                                    <input
                                        v-model="session.description"
                                        type="text"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="btn-emerald inline-flex min-h-12 items-center gap-2 rounded-xl px-6 text-sm font-bold shadow-sm disabled:opacity-60"
                    >
                        <Save class="h-4 w-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Event & Sesi' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Archive Confirm -->
        <div v-if="deleteOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="deleteOpen = false" />
            <div class="relative w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Arsipkan Event Ini?</h3>
                <p class="text-sm text-[#57534E]">
                    Event <strong>{{ event.title }}</strong> beserta tampilan publiknya akan di-soft-delete.
                </p>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] px-4 text-sm font-semibold text-[#57534E]"
                        @click="deleteOpen = false"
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