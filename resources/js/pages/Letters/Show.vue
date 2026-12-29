<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Download,
    Lock,
    Paperclip,
    Pencil,
    Printer,
    Save,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime } from '@/lib/format';

interface LetterDetail {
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
    updated_at: string;
    creator: { id: number; name: string } | null;
    period: { id: number; name: string } | null;
}

const props = defineProps<{
    letter: LetterDetail;
    hasFile: boolean;
    canUpdate: boolean;
    canDelete: boolean;
}>();

const editing = ref(false);
const confirmDeleteOpen = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);

const knownKeys = ['tanggal', 'waktu', 'tempat', 'agenda', 'catatan'];

const extraPayloadEntries = computed(() => {
    if (!props.letter.payload) return [];
    return Object.entries(props.letter.payload).filter(
        ([k, v]) => !knownKeys.includes(k) && v !== null && v !== '',
    );
});

const form = useForm({
    recipient: props.letter.recipient,
    subject: props.letter.subject,
    payload: {
        tanggal: String(props.letter.payload?.tanggal ?? ''),
        waktu: String(props.letter.payload?.waktu ?? ''),
        tempat: String(props.letter.payload?.tempat ?? ''),
        agenda: String(props.letter.payload?.agenda ?? ''),
        catatan: String(props.letter.payload?.catatan ?? ''),
    },
    file: null as File | null,
});

const startEdit = () => {
    form.recipient = props.letter.recipient;
    form.subject = props.letter.subject;
    form.payload = {
        tanggal: String(props.letter.payload?.tanggal ?? ''),
        waktu: String(props.letter.payload?.waktu ?? ''),
        tempat: String(props.letter.payload?.tempat ?? ''),
        agenda: String(props.letter.payload?.agenda ?? ''),
        catatan: String(props.letter.payload?.catatan ?? ''),
    };
    form.file = null;
    form.clearErrors();
    editing.value = true;
};

const onFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.file = input.files?.[0] ?? null;
};

const submitUpdate = () => {
    const mergedPayload: Record<string, any> = { ...(props.letter.payload ?? {}) };
    knownKeys.forEach((k) => {
        const val = (form.payload as Record<string, string>)[k]?.trim() ?? '';
        if (val !== '') {
            mergedPayload[k] = val;
        } else {
            delete mergedPayload[k];
        }
    });

    const payloadOrNull = Object.keys(mergedPayload).length > 0 ? mergedPayload : null;

    if (form.file) {
        form.transform((data) => ({
            _method: 'put',
            recipient: data.recipient,
            subject: data.subject,
            payload: payloadOrNull,
            file: data.file,
        })).post(`/surat/${props.letter.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editing.value = false;
                if (fileInputRef.value) fileInputRef.value.value = '';
            },
        });
    } else {
        form.transform((data) => ({
            recipient: data.recipient,
            subject: data.subject,
            payload: payloadOrNull,
        })).put(`/surat/${props.letter.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editing.value = false;
            },
        });
    }
};

const deleteLetter = () => {
    router.delete(`/surat/${props.letter.id}`, {
        onFinish: () => {
            confirmDeleteOpen.value = false;
        },
    });
};

const printPage = () => {
    window.print();
};
</script>

<template>
    <StaffLayout :title="`Surat ${letter.letter_number}`">
        <Head :title="`${letter.letter_number} — Remas Ar-Ridlo`" />

        <div class="space-y-5">
            <!-- Top Action Bar -->
            <div class="no-print flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/surat"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Administrasi Surat
                </Link>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="hasFile"
                        :href="`/surat/${letter.id}/download`"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                    >
                        <Download class="h-4 w-4" />
                        Unduh PDF
                    </a>
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                        @click="printPage"
                    >
                        <Printer class="h-4 w-4" />
                        Cetak Ringkasan
                    </button>
                    <button
                        v-if="canUpdate && !editing"
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                        @click="startEdit"
                    >
                        <Pencil class="h-4 w-4" />
                        Edit Isi
                    </button>
                    <button
                        v-if="canDelete"
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 text-xs font-bold text-[#B91C1C] hover:bg-[#FEE2E2]"
                        @click="confirmDeleteOpen = true"
                    >
                        <Trash2 class="h-4 w-4" />
                        Hapus Arsip
                    </button>
                </div>
            </div>

            <!-- Main Document Card -->
            <article class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm">
                <div class="bg-accent-strip h-2 w-full" />

                <div class="border-b border-[#E7E5E4] px-6 py-5 sm:px-8">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="inline-flex items-center gap-1.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-bold text-[#065F46]">
                                <Lock class="h-3 w-3" />
                                Nomor Terkunci • {{ letter.letter_type }}
                            </div>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-[#1C1917] tabular-nums sm:text-3xl">
                                {{ letter.letter_number }}
                            </h2>
                            <p class="mt-1 text-xs text-[#57534E]">
                                Tahun {{ letter.year }} • Urutan ke-{{ letter.sequence_no }}
                                <template v-if="letter.period"> • {{ letter.period.name }}</template>
                            </p>
                        </div>

                        <div class="text-left text-xs text-[#57534E] sm:text-right">
                            <p>Dibuat: <span class="font-semibold text-[#1C1917] tabular-nums">{{ formatDateTime(letter.created_at) }}</span></p>
                            <p v-if="letter.creator">Oleh: <span class="font-semibold text-[#1C1917]">{{ letter.creator.name }}</span></p>
                            <p class="mt-1">
                                File PDF:
                                <span
                                    class="font-bold"
                                    :class="hasFile ? 'text-[#065F46]' : 'text-[#B45309]'"
                                >
                                    {{ hasFile ? 'Tersedia' : 'Belum diunggah' }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- View Mode -->
                <div v-if="!editing" class="space-y-6 px-6 py-6 sm:px-8">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                            <dt class="text-xs font-bold text-[#78716C] uppercase">Tujuan / Penerima</dt>
                            <dd class="mt-1 font-bold text-[#1C1917]">{{ letter.recipient }}</dd>
                        </div>
                        <div class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                            <dt class="text-xs font-bold text-[#78716C] uppercase">Perihal</dt>
                            <dd class="mt-1 font-bold text-[#1C1917]">{{ letter.subject }}</dd>
                        </div>
                    </dl>

                    <div
                        v-if="letter.payload && Object.keys(letter.payload).length > 0"
                        class="space-y-3 rounded-xl border border-[#E7E5E4] bg-white p-5"
                    >
                        <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">
                            Detail Acara / Isi Surat
                        </p>
                        <dl class="space-y-2.5 text-sm">
                            <div v-if="letter.payload.tanggal" class="grid gap-1 sm:grid-cols-4">
                                <dt class="text-[#57534E]">Hari / Tanggal</dt>
                                <dd class="font-semibold text-[#1C1917] sm:col-span-3">{{ letter.payload.tanggal }}</dd>
                            </div>
                            <div v-if="letter.payload.waktu" class="grid gap-1 sm:grid-cols-4">
                                <dt class="text-[#57534E]">Waktu</dt>
                                <dd class="font-semibold text-[#1C1917] sm:col-span-3">{{ letter.payload.waktu }}</dd>
                            </div>
                            <div v-if="letter.payload.tempat" class="grid gap-1 sm:grid-cols-4">
                                <dt class="text-[#57534E]">Tempat</dt>
                                <dd class="font-semibold text-[#1C1917] sm:col-span-3">{{ letter.payload.tempat }}</dd>
                            </div>
                            <div v-if="letter.payload.agenda" class="grid gap-1 sm:grid-cols-4">
                                <dt class="text-[#57534E]">Agenda</dt>
                                <dd class="whitespace-pre-line text-[#1C1917] sm:col-span-3">{{ letter.payload.agenda }}</dd>
                            </div>
                            <div v-if="letter.payload.catatan" class="grid gap-1 sm:grid-cols-4">
                                <dt class="text-[#57534E]">Catatan</dt>
                                <dd class="italic text-[#44403C] sm:col-span-3">{{ letter.payload.catatan }}</dd>
                            </div>
                            <div v-for="[k, v] in extraPayloadEntries" :key="k" class="grid gap-1 sm:grid-cols-4">
                                <dt class="capitalize text-[#57534E]">{{ k }}</dt>
                                <dd class="text-[#1C1917] sm:col-span-3">{{ typeof v === 'object' ? JSON.stringify(v) : v }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Edit Mode -->
                <form v-else class="space-y-5 px-6 py-6 sm:px-8" @submit.prevent="submitUpdate">
                    <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-xs font-medium text-[#B45309]">
                        Nomor surat, jenis surat, dan urutan tetap terkunci. Hanya isi dan lampiran PDF yang diperbarui.
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tujuan / Penerima *</label>
                            <input
                                v-model="form.recipient"
                                type="text"
                                maxlength="200"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                                required
                            />
                            <p v-if="form.errors.recipient" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.recipient }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Perihal *</label>
                            <input
                                v-model="form.subject"
                                type="text"
                                maxlength="255"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                                required
                            />
                            <p v-if="form.errors.subject" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.subject }}</p>
                        </div>
                    </div>

                    <div class="grid gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Hari / Tanggal</label>
                            <input
                                v-model="form.payload.tanggal"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Waktu</label>
                            <input
                                v-model="form.payload.waktu"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Tempat</label>
                            <input
                                v-model="form.payload.tempat"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Agenda</label>
                            <textarea
                                v-model="form.payload.agenda"
                                rows="3"
                                class="w-full rounded-xl border border-[#E7E5E4] bg-white p-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-[#57534E]">Catatan</label>
                            <input
                                v-model="form.payload.catatan"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-[#57534E]">
                            Ganti / Unggah File PDF (opsional, maks. 5 MB)
                        </label>
                        <div class="flex flex-wrap items-center gap-3">
                            <label
                                class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                            >
                                <Paperclip class="h-4 w-4 text-[#065F46]" />
                                Pilih File PDF
                                <input
                                    ref="fileInputRef"
                                    type="file"
                                    accept="application/pdf,.pdf"
                                    class="hidden"
                                    @change="onFileChange"
                                />
                            </label>
                            <span v-if="form.file" class="text-xs font-semibold text-[#065F46]">
                                {{ form.file.name }}
                            </span>
                        </div>
                        <p v-if="form.errors.file" class="text-xs text-[#B91C1C]">{{ form.errors.file }}</p>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] px-4 text-xs font-semibold text-[#57534E] hover:bg-[#F5F5F4]"
                            @click="editing = false"
                        >
                            <X class="h-4 w-4" /> Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                        >
                            <Save class="h-4 w-4" />
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </article>
        </div>

        <!-- Delete Modal -->
        <div v-if="confirmDeleteOpen" class="no-print fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="confirmDeleteOpen = false" />
            <div class="relative w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Hapus Arsip Surat?</h3>
                <p class="text-sm text-[#57534E]">
                    Arsip <strong class="text-[#1C1917]">{{ letter.letter_number }}</strong> beserta file PDF-nya akan dihapus permanen. Tindakan ini dicatat di Log Audit.
                </p>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] px-4 text-sm font-semibold text-[#57534E]"
                        @click="confirmDeleteOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="min-h-10 rounded-xl bg-[#DC2626] px-4 text-sm font-bold text-white hover:bg-[#B91C1C]"
                        @click="deleteLetter"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>