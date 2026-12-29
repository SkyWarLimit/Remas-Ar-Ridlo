<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ImagePlus, Trash2, Upload } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';

type SlotKey = 'remas' | 'mosque';

const props = defineProps<{
    settingId: number;
}>();

const page = usePage();

const branding = computed(
    () =>
        (page.props.branding as
            | {
                  logo_url?: string | null;
                  mosque_logo_url?: string | null;
              }
            | undefined) ?? {},
);

const slots: { key: SlotKey; title: string; hint: string }[] = [
    {
        key: 'remas',
        title: 'Logo Remas / Utama',
        hint: 'Dipakai di navbar publik, sidebar & header HP pengurus, kuitansi digital, dan ikon tab browser.',
    },
    {
        key: 'mosque',
        title: 'Logo Masjid (Opsional)',
        hint: 'Dipakai berdampingan dengan logo Remas di kuitansi digital dan kop cetak laporan/surat.',
    },
];

const inputRefs = ref<Partial<Record<SlotKey, HTMLInputElement | null>>>({});
const previews = ref<Record<SlotKey, string | null>>({
    remas: null,
    mosque: null,
});

const remasForm = useForm<{ slot: SlotKey; logo: File | null }>({ slot: 'remas', logo: null });
const mosqueForm = useForm<{ slot: SlotKey; logo: File | null }>({ slot: 'mosque', logo: null });

const formFor = (slot: SlotKey) => (slot === 'mosque' ? mosqueForm : remasForm);
const currentUrlFor = (slot: SlotKey) => (slot === 'mosque' ? branding.value.mosque_logo_url : branding.value.logo_url);

const clearPreview = (slot: SlotKey) => {
    const existing = previews.value[slot];
    if (existing) {
        URL.revokeObjectURL(existing);
        previews.value[slot] = null;
    }
    const input = inputRefs.value[slot];
    if (input) input.value = '';
    formFor(slot).reset('logo');
};

const onFileChange = (slot: SlotKey, event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    if (previews.value[slot]) {
        URL.revokeObjectURL(previews.value[slot]!);
        previews.value[slot] = null;
    }

    const form = formFor(slot);
    form.clearErrors();
    form.logo = file;

    if (file) {
        previews.value[slot] = URL.createObjectURL(file);
    }
};

const upload = (slot: SlotKey) => {
    const form = formFor(slot);
    if (!form.logo) return;

    form.post(`/admin/pengaturan/${props.settingId}/logo`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => clearPreview(slot),
    });
};

const removeLogo = (slot: SlotKey, title: string) => {
    if (!window.confirm(`Hapus ${title} dan kembalikan ke tampilan default?`)) return;

    router.delete(`/admin/pengaturan/${props.settingId}/logo/${slot}`, {
        preserveScroll: true,
        onSuccess: () => clearPreview(slot),
    });
};

onBeforeUnmount(() => {
    if (previews.value.remas) URL.revokeObjectURL(previews.value.remas);
    if (previews.value.mosque) URL.revokeObjectURL(previews.value.mosque);
});
</script>

<template>
    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
        <div class="mb-4">
            <h2 class="text-base font-bold text-[#1C1917]">Identitas Logo Aplikasi</h2>
            <p class="text-xs text-[#57534E]">
                Format PNG (transparan disarankan), JPG, atau WebP • Maksimal 2 MB per file • Rasio kotak (1:1) paling rapi.
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div
                v-for="item in slots"
                :key="item.key"
                class="flex flex-col justify-between gap-4 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
            >
                <div class="flex items-start gap-3.5">
                    <div
                        v-if="previews[item.key]"
                        class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-[#059669] bg-white p-1"
                    >
                        <img :src="previews[item.key]!" :alt="item.title" class="h-full w-full object-contain" />
                    </div>
                    <BrandLogo v-else :variant="item.key" size="xl" />

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-[#1C1917]">{{ item.title }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-[#57534E]">{{ item.hint }}</p>
                        <p v-if="previews[item.key]" class="mt-1.5 text-[11px] font-semibold text-[#065F46]">
                            Pratinjau gambar baru — klik "Simpan Logo" untuk menerapkan.
                        </p>
                    </div>
                </div>

                <div class="space-y-2">
                    <input
                        :ref="(el) => (inputRefs[item.key] = el as HTMLInputElement | null)"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="hidden"
                        @change="onFileChange(item.key, $event)"
                    />

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-semibold text-[#1C1917] transition hover:bg-[#F5F5F4]"
                            @click="inputRefs[item.key]?.click()"
                        >
                            <ImagePlus class="h-3.5 w-3.5" />
                            {{ currentUrlFor(item.key) || previews[item.key] ? 'Ganti File' : 'Pilih File' }}
                        </button>

                        <button
                            v-if="formFor(item.key).logo"
                            type="button"
                            :disabled="formFor(item.key).processing"
                            class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold disabled:opacity-60"
                            @click="upload(item.key)"
                        >
                            <Upload class="h-3.5 w-3.5" />
                            {{ formFor(item.key).processing ? 'Mengunggah...' : 'Simpan Logo' }}
                        </button>

                        <button
                            v-if="formFor(item.key).logo"
                            type="button"
                            class="inline-flex min-h-9 items-center rounded-xl border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-semibold text-[#57534E] hover:bg-[#F5F5F4]"
                            @click="clearPreview(item.key)"
                        >
                            Batal
                        </button>

                        <button
                            v-if="currentUrlFor(item.key) && !formFor(item.key).logo"
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEE2E2]"
                            @click="removeLogo(item.key, item.title)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            Hapus
                        </button>
                    </div>

                    <p v-if="formFor(item.key).errors.logo" class="text-xs font-medium text-[#B91C1C]">
                        {{ formFor(item.key).errors.logo }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>