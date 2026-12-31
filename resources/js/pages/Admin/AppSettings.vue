<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Archive,
    ImagePlus,
    Info,
    Plus,
    QrCode,
    Save,
    Settings,
    Shield,
    Sparkles,
    Trash2,
    Upload,
    UserRound,
    X,
    ZoomIn,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import LogoSettingsCard from '@/components/remas/LogoSettingsCard.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime } from '@/lib/format';

interface OfficerItem {
    role: string;
    name: string;
    photo_path?: string | null;
    photo_url?: string | null;
    persisted?: boolean;
}

interface AppSettingItem {
    id: number;
    key: string;
    value: Record<string, any>;
    description: string | null;
    updated_at: string;
    updater: { id: number; name: string } | null;
}

interface HomeHeroSection {
    label: string;
    hint: string;
    titleKey: string;
    descKey: string;
    titlePlaceholder: string;
    descPlaceholder: string;
}

const props = defineProps<{
    settings: AppSettingItem[];
    qrisImageUrl?: string | null;
    qurbanQrisImageUrl?: string | null;
}>();

const orgProfileSettingId = computed(
    () => props.settings.find((item) => item.key === 'org_profile')?.id ?? null,
);

const keyTitles: Record<string, string> = {
    org_profile: 'Profil Organisasi & Masjid',
    home_hero: 'Teks Banner Utama Beranda (/)',
    about_page: 'Konten Halaman Tentang Remas (/tentang)',
    mosque_about_page: 'Konten Halaman Tentang Masjid (/tentang)',
    letter_format: 'Format Penomoran Surat',
    public_board: 'Papan Rekap Publik Live',
    self_service: 'Layanan Mandiri Warga',
    payment_qris: 'QRIS Statis & Rekening Cadangan (Zakat)',
    qurban_payment_qris: 'QRIS & Pembayaran Qurban',
    qurban_access: 'Akses Modul Qurban',
    archive_access: 'Akses Arsip Laporan Periode Lalu',
};

const homeHeroSections: HomeHeroSection[] = [
    {
        label: 'Slide 1 — Ucapan Salam & Sapaan Awal',
        hint: 'Selalu tampil sebagai slide pembuka di semua mode periode.',
        titleKey: 'greeting_title',
        descKey: 'greeting_description',
        titlePlaceholder: "Assalamu'alaikum Warahmatullahi Wabarakatuh",
        descPlaceholder:
            'Selamat datang di pusat layanan dan informasi digital Remas Ar-Ridlo. Pantau rekap amanah secara transparan, jadwal kajian rutin, hingga agenda kegiatan jamaah dalam satu tempat.',
    },
    {
        label: 'Slide 2 — Periode Ramadan',
        hint: 'Tampil otomatis saat periode Ramadan sedang aktif.',
        titleKey: 'ramadan_title',
        descKey: 'ramadan_description',
        titlePlaceholder: 'Layanan Zakat & Donasi Takjil Ramadan',
        descPlaceholder:
            'Ajukan setoran zakat fitrah, mal, fidyah, maupun infaq dengan rincian terpisah beras & uang, atau pilih hari berbagi takjil untuk jamaah masjid.',
    },
    {
        label: 'Slide 2 — Periode Idul Adha (Qurban)',
        hint: 'Tampil otomatis saat periode Idul Adha sedang aktif.',
        titleKey: 'qurban_title',
        descKey: 'qurban_description',
        titlePlaceholder: 'Layanan Qurban Transparan & Terpantau',
        descPlaceholder:
            'Lihat ketersediaan slot patungan sapi, daftar hewan qurban kambing/domba, serta pantau status penyembelihan hingga distribusi secara langsung.',
    },
    {
        label: 'Slide 2 — Di Luar Periode Musiman',
        hint: 'Tampil saat belum ada periode Ramadan maupun Idul Adha yang aktif.',
        titleKey: 'agenda_title',
        descKey: 'agenda_description',
        titlePlaceholder: 'Agenda Kajian Rutin & Program Jamaah',
        descPlaceholder:
            'Ikuti jadwal pengajian rutin, daftar khotib Jumat, serta beragam kegiatan keagamaan dan sosial yang diselenggarakan bersama remaja masjid.',
    },
];

const drafts = reactive<Record<number, any>>({});
const rawJsonDrafts = reactive<Record<number, string>>({});
const savingId = ref<number | null>(null);
const localErrors = reactive<Record<number, string>>({});

const isAboutKey = (key: string): boolean => key === 'about_page' || key === 'mosque_about_page';

const hydrateDrafts = (items: AppSettingItem[]) => {
    items.forEach((s) => {
        const cloned = JSON.parse(JSON.stringify(s.value ?? {}));

        if (s.key === 'public_board') {
            cloned.enabled = Boolean(cloned.enabled ?? true);
            cloned.show_muzakki_list = Boolean(cloned.show_muzakki_list ?? true);
            cloned.show_qurban_list = Boolean(cloned.show_qurban_list ?? true);
            cloned.cache_ttl_seconds = Number(cloned.cache_ttl_seconds ?? 20);
        } else if (s.key === 'self_service') {
            cloned.zakat_enabled = Boolean(cloned.zakat_enabled ?? true);
            cloned.takjil_enabled = Boolean(cloned.takjil_enabled ?? true);
            cloned.zakat_rice_enabled = Boolean(cloned.zakat_rice_enabled ?? true);
            cloned.qurban_enabled = Boolean(cloned.qurban_enabled ?? true);
        } else if (s.key === 'qurban_access') {
            cloned.allow_operator = Boolean(cloned.allow_operator ?? false);
            cloned.allow_pengawas = Boolean(cloned.allow_pengawas ?? false);
        } else if (s.key === 'archive_access') {
            cloned.allow_operator = Boolean(cloned.allow_operator ?? false);
            cloned.allow_pengawas = Boolean(cloned.allow_pengawas ?? false);
        } else if (s.key === 'payment_qris') {
            cloned.qris_label = cloned.qris_label ?? '';
            cloned.bank_account_info = cloned.bank_account_info ?? '';
        } else if (s.key === 'qurban_payment_qris') {
            cloned.qris_label = cloned.qris_label ?? '';
            cloned.bank_account_info = cloned.bank_account_info ?? '';
            cloned.allow_on_site_payment = Boolean(cloned.allow_on_site_payment ?? true);
        } else if (s.key === 'home_hero') {
            cloned.greeting_title = cloned.greeting_title ?? '';
            cloned.greeting_description = cloned.greeting_description ?? '';
            cloned.ramadan_title = cloned.ramadan_title ?? '';
            cloned.ramadan_description = cloned.ramadan_description ?? '';
            cloned.qurban_title = cloned.qurban_title ?? '';
            cloned.qurban_description = cloned.qurban_description ?? '';
            cloned.agenda_title = cloned.agenda_title ?? '';
            cloned.agenda_description = cloned.agenda_description ?? '';
        } else if (isAboutKey(s.key)) {
            cloned.headline = cloned.headline ?? '';
            cloned.history = cloned.history ?? '';
            cloned.vision = cloned.vision ?? '';
            cloned.mission = cloned.mission ?? '';
            cloned.maps_url = cloned.maps_url ?? '';
            cloned.social_instagram = cloned.social_instagram ?? '';
            cloned.email = cloned.email ?? '';
            cloned.officers = Array.isArray(cloned.officers)
                ? cloned.officers.map(
                      (o: any): OfficerItem => ({
                          role: String(o?.role ?? ''),
                          name: String(o?.name ?? ''),
                          photo_path: o?.photo_path ?? null,
                          photo_url: o?.photo_url ?? null,
                          persisted: true,
                      }),
                  )
                : [];
        }

        drafts[s.id] = cloned;
        if (!keyTitles[s.key]) {
            rawJsonDrafts[s.id] = JSON.stringify(s.value ?? {}, null, 2);
        }
    });
};

hydrateDrafts(props.settings);

watch(
    () => props.settings,
    (items) => hydrateDrafts(items),
    { deep: true },
);

const addOfficer = (settingId: number) => {
    if (!Array.isArray(drafts[settingId].officers)) {
        drafts[settingId].officers = [];
    }
    if (drafts[settingId].officers.length >= 20) return;
    drafts[settingId].officers.push({
        role: '',
        name: '',
        photo_path: null,
        photo_url: null,
        persisted: false,
    });
};

const removeOfficer = (settingId: number, idx: number) => {
    drafts[settingId].officers.splice(idx, 1);
};

// Cegah pergeseran indeks saat upload/hapus foto pengurus sebelum daftar disimpan
const hasUnsavedOfficerChanges = (setting: AppSettingItem): boolean => {
    if (!isAboutKey(setting.key)) return false;
    const saved = Array.isArray(setting.value?.officers) ? setting.value.officers : [];
    const draft = Array.isArray(drafts[setting.id]?.officers) ? drafts[setting.id].officers : [];

    if (saved.length !== draft.length) return true;

    return saved.some((row: any, idx: number) => {
        const d = draft[idx];
        if (!d) return true;
        return (
            String(row?.photo_path ?? '') !== String(d?.photo_path ?? '') ||
            String(row?.role ?? '').trim() !== String(d?.role ?? '').trim() ||
            String(row?.name ?? '').trim() !== String(d?.name ?? '').trim()
        );
    });
};

// --- Officer Photo Upload / Delete ---
const officerPhotoInputRefs = reactive<Record<string, HTMLInputElement | null>>({});
const officerPhotoUploading = reactive<Record<string, boolean>>({});
const officerPhotoErrors = reactive<Record<string, string>>({});

const officerPhotoKey = (settingId: number, idx: number): string => `${settingId}-${idx}`;

const setOfficerPhotoInputRef = (key: string, el: unknown) => {
    officerPhotoInputRefs[key] = el instanceof HTMLInputElement ? el : null;
};

const triggerOfficerPhotoPick = (setting: AppSettingItem, idx: number) => {
    const key = officerPhotoKey(setting.id, idx);
    if (hasUnsavedOfficerChanges(setting)) {
        officerPhotoErrors[key] =
            'Simpan perubahan daftar pengurus terlebih dahulu sebelum mengunggah atau menghapus foto.';
        return;
    }
    officerPhotoErrors[key] = '';
    officerPhotoInputRefs[key]?.click();
};

const onOfficerPhotoChange = (setting: AppSettingItem, idx: number, event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    const key = officerPhotoKey(setting.id, idx);

    if (!file) return;

    if (hasUnsavedOfficerChanges(setting)) {
        officerPhotoErrors[key] =
            'Simpan perubahan daftar pengurus terlebih dahulu sebelum mengunggah foto.';
        target.value = '';
        return;
    }

    officerPhotoErrors[key] = '';
    officerPhotoUploading[key] = true;

    router.post(
        `/admin/pengaturan/${setting.id}/pengurus/${idx}/foto`,
        { photo: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => {
                officerPhotoErrors[key] = String(
                    errors.photo ?? Object.values(errors)[0] ?? 'Gagal mengunggah foto pengurus.',
                );
            },
            onFinish: () => {
                officerPhotoUploading[key] = false;
                target.value = '';
            },
        },
    );
};

const deleteOfficerPhoto = (setting: AppSettingItem, idx: number) => {
    const key = officerPhotoKey(setting.id, idx);
    if (hasUnsavedOfficerChanges(setting)) {
        officerPhotoErrors[key] =
            'Simpan perubahan daftar pengurus terlebih dahulu sebelum menghapus foto.';
        return;
    }

    if (!window.confirm('Hapus foto pengurus ini?')) return;

    officerPhotoErrors[key] = '';
    officerPhotoUploading[key] = true;

    router.delete(`/admin/pengaturan/${setting.id}/pengurus/${idx}/foto`, {
        preserveScroll: true,
        onError: (errors) => {
            officerPhotoErrors[key] = String(
                errors.photo ?? Object.values(errors)[0] ?? 'Gagal menghapus foto pengurus.',
            );
        },
        onFinish: () => {
            officerPhotoUploading[key] = false;
        },
    });
};

const saveSetting = (setting: AppSettingItem) => {
    localErrors[setting.id] = '';
    let payloadValue = JSON.parse(JSON.stringify(drafts[setting.id]));

    if (setting.key === 'payment_qris') {
        payloadValue = {
            qris_label: String(payloadValue.qris_label ?? '').trim() || null,
            bank_account_info: String(payloadValue.bank_account_info ?? '').trim() || null,
        };
    } else if (setting.key === 'qurban_payment_qris') {
        payloadValue = {
            qris_label: String(payloadValue.qris_label ?? '').trim() || null,
            bank_account_info: String(payloadValue.bank_account_info ?? '').trim() || null,
            allow_on_site_payment: Boolean(payloadValue.allow_on_site_payment ?? true),
        };
    } else if (setting.key === 'public_board') {
        payloadValue = {
            enabled: Boolean(payloadValue.enabled ?? true),
            show_muzakki_list: Boolean(payloadValue.show_muzakki_list ?? true),
            show_qurban_list: Boolean(payloadValue.show_qurban_list ?? true),
            cache_ttl_seconds: Number(payloadValue.cache_ttl_seconds ?? 20),
        };
    } else if (setting.key === 'self_service') {
        payloadValue = {
            zakat_enabled: Boolean(payloadValue.zakat_enabled ?? true),
            zakat_rice_enabled: Boolean(payloadValue.zakat_rice_enabled ?? true),
            takjil_enabled: Boolean(payloadValue.takjil_enabled ?? true),
            qurban_enabled: Boolean(payloadValue.qurban_enabled ?? true),
        };
    } else if (setting.key === 'qurban_access' || setting.key === 'archive_access') {
        payloadValue = {
            allow_operator: Boolean(payloadValue.allow_operator ?? false),
            allow_pengawas: Boolean(payloadValue.allow_pengawas ?? false),
        };
    } else if (setting.key === 'home_hero') {
        const trimOrNull = (val: unknown): string | null => {
            const trimmed = String(val ?? '').trim();
            return trimmed.length > 0 ? trimmed : null;
        };

        payloadValue = {
            greeting_title: trimOrNull(payloadValue.greeting_title),
            greeting_description: trimOrNull(payloadValue.greeting_description),
            ramadan_title: trimOrNull(payloadValue.ramadan_title),
            ramadan_description: trimOrNull(payloadValue.ramadan_description),
            qurban_title: trimOrNull(payloadValue.qurban_title),
            qurban_description: trimOrNull(payloadValue.qurban_description),
            agenda_title: trimOrNull(payloadValue.agenda_title),
            agenda_description: trimOrNull(payloadValue.agenda_description),
        };
    } else if (isAboutKey(setting.key)) {
        const cleanedOfficers = Array.isArray(payloadValue.officers)
            ? payloadValue.officers
                  .map((o: any) => ({
                      role: String(o?.role ?? '').trim(),
                      name: String(o?.name ?? '').trim(),
                      photo_path: o?.photo_path ? String(o.photo_path).trim() : null,
                  }))
                  .filter((o: { role: string; name: string }) => o.role !== '' || o.name !== '')
            : [];

        payloadValue = {
            headline: String(payloadValue.headline ?? '').trim() || null,
            history: String(payloadValue.history ?? '').trim() || null,
            vision: String(payloadValue.vision ?? '').trim() || null,
            mission: String(payloadValue.mission ?? '').trim() || null,
            officers: cleanedOfficers,
            maps_url: String(payloadValue.maps_url ?? '').trim() || null,
            social_instagram: String(payloadValue.social_instagram ?? '').trim() || null,
            email: String(payloadValue.email ?? '').trim() || null,
        };
    } else if (!keyTitles[setting.key]) {
        try {
            payloadValue = JSON.parse(rawJsonDrafts[setting.id]);
        } catch {
            localErrors[setting.id] = 'Format JSON tidak valid.';
            return;
        }
    }

    savingId.value = setting.id;
    router.put(
        `/admin/pengaturan/${setting.id}`,
        { value: payloadValue },
        {
            preserveScroll: true,
            onError: (errors) => {
                const firstErr = Object.values(errors)[0];
                if (firstErr) localErrors[setting.id] = String(firstErr);
            },
            onFinish: () => {
                savingId.value = null;
            },
        },
    );
};

// --- QRIS Upload / Delete (Terisolasi per key: payment_qris & qurban_payment_qris) ---
const qrisInputRefs = reactive<Record<string, HTMLInputElement | null>>({});
const qrisFiles = reactive<Record<string, File | null>>({});
const qrisPreviews = reactive<Record<string, string | null>>({});
const qrisUploading = reactive<Record<string, boolean>>({});
const qrisErrors = reactive<Record<string, string>>({});
const zoomedQris = ref<{ url: string; title: string } | null>(null);

const setQrisInputRef = (key: string, el: unknown) => {
    qrisInputRefs[key] = el instanceof HTMLInputElement ? el : null;
};

const savedQrisUrl = (settingKey: string): string | null => {
    if (settingKey === 'payment_qris') return props.qrisImageUrl ?? null;
    if (settingKey === 'qurban_payment_qris') return props.qurbanQrisImageUrl ?? null;
    return null;
};

const activeQrisDisplay = (settingKey: string): string | null =>
    qrisPreviews[settingKey] || savedQrisUrl(settingKey) || null;

const clearQrisPreview = (settingKey: string) => {
    if (qrisPreviews[settingKey]) {
        URL.revokeObjectURL(qrisPreviews[settingKey]!);
        qrisPreviews[settingKey] = null;
    }
    qrisFiles[settingKey] = null;
    qrisErrors[settingKey] = '';
    const input = qrisInputRefs[settingKey];
    if (input) input.value = '';
};

const onQrisFileChange = (settingKey: string, event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    if (qrisPreviews[settingKey]) {
        URL.revokeObjectURL(qrisPreviews[settingKey]!);
        qrisPreviews[settingKey] = null;
    }

    qrisErrors[settingKey] = '';
    qrisFiles[settingKey] = file;

    if (file) {
        qrisPreviews[settingKey] = URL.createObjectURL(file);
    }
};

const uploadQris = (setting: AppSettingItem) => {
    const file = qrisFiles[setting.key];
    if (!file) return;

    qrisErrors[setting.key] = '';
    qrisUploading[setting.key] = true;

    router.post(
        `/admin/pengaturan/${setting.id}/qris`,
        { qris: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => clearQrisPreview(setting.key),
            onError: (errors) => {
                qrisErrors[setting.key] = String(
                    errors.qris ?? Object.values(errors)[0] ?? 'Gagal mengunggah foto QRIS.',
                );
            },
            onFinish: () => {
                qrisUploading[setting.key] = false;
            },
        },
    );
};

const deleteQris = (setting: AppSettingItem) => {
    const label = setting.key === 'qurban_payment_qris' ? 'QRIS Qurban' : 'QRIS Zakat';
    if (!window.confirm(`Hapus foto ${label} saat ini?`)) return;

    qrisErrors[setting.key] = '';
    qrisUploading[setting.key] = true;

    router.delete(`/admin/pengaturan/${setting.id}/qris`, {
        preserveScroll: true,
        onSuccess: () => clearQrisPreview(setting.key),
        onError: (errors) => {
            qrisErrors[setting.key] = String(
                errors.qris ?? Object.values(errors)[0] ?? 'Gagal menghapus foto QRIS.',
            );
        },
        onFinish: () => {
            qrisUploading[setting.key] = false;
        },
    });
};

const openQrisZoom = (settingKey: string, title: string) => {
    const url = activeQrisDisplay(settingKey);
    if (!url) return;
    zoomedQris.value = { url, title };
};

onBeforeUnmount(() => {
    Object.values(qrisPreviews).forEach((url) => {
        if (url) URL.revokeObjectURL(url);
    });
});
</script>

<template>
    <StaffLayout title="Pengaturan Aplikasi">
        <Head title="Pengaturan Aplikasi — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Pengaturan Aplikasi</h2>
                <p class="mt-0.5 text-sm text-[#57534E]">
                    Khusus System Admin. Setiap perubahan dicatat otomatis di Log Audit.
                </p>
            </div>

            <LogoSettingsCard v-if="orgProfileSettingId" :setting-id="orgProfileSettingId" />

            <div class="grid gap-5 lg:grid-cols-2">
                <section
                    v-for="setting in settings"
                    :key="setting.id"
                    class="flex flex-col justify-between gap-5 rounded-2xl border border-[#E7E5E4] bg-white p-5"
                    :class="
                        setting.key === 'payment_qris' ||
                        setting.key === 'qurban_payment_qris' ||
                        setting.key === 'home_hero' ||
                        isAboutKey(setting.key)
                            ? 'lg:col-span-2'
                            : ''
                    "
                >
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3 border-b border-[#E7E5E4] pb-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <QrCode
                                        v-if="setting.key === 'payment_qris' || setting.key === 'qurban_payment_qris'"
                                        class="h-4 w-4 text-[#065F46]"
                                    />
                                    <Sparkles v-else-if="setting.key === 'home_hero'" class="h-4 w-4 text-[#065F46]" />
                                    <Info v-else-if="isAboutKey(setting.key)" class="h-4 w-4 text-[#065F46]" />
                                    <Shield v-else-if="setting.key === 'qurban_access'" class="h-4 w-4 text-[#065F46]" />
                                    <Archive v-else-if="setting.key === 'archive_access'" class="h-4 w-4 text-[#065F46]" />
                                    <Settings v-else class="h-4 w-4 text-[#065F46]" />
                                    <h3 class="text-base font-extrabold text-[#1C1917]">
                                        {{ keyTitles[setting.key] ?? setting.key }}
                                    </h3>
                                </div>
                                <p v-if="setting.description" class="mt-1 text-xs text-[#57534E]">
                                    {{ setting.description }}
                                </p>
                            </div>
                            <span class="rounded-full bg-[#F5F5F4] px-2.5 py-0.5 text-[11px] font-bold text-[#57534E]">
                                {{ setting.key }}
                            </span>
                        </div>

                        <!-- org_profile -->
                        <div v-if="setting.key === 'org_profile'" class="space-y-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Organisasi *</label>
                                <input v-model="drafts[setting.id].organization_name" type="text" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Masjid *</label>
                                <input v-model="drafts[setting.id].mosque_name" type="text" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Alamat</label>
                                <textarea v-model="drafts[setting.id].address" rows="2" class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">No. WhatsApp Panitia</label>
                                <input v-model="drafts[setting.id].whatsapp_committee" type="text" placeholder="6281234567890" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums" />
                            </div>
                        </div>

                        <!-- home_hero -->
                        <div v-else-if="setting.key === 'home_hero'" class="space-y-4">
                            <p class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#065F46]">
                                Kosongkan kolom mana pun jika ingin memakai teks bawaan otomatis dari portal. Perubahan langsung tampil di slideshow banner utama <strong>Beranda (/)</strong>.
                            </p>

                            <div class="grid gap-4 lg:grid-cols-2">
                                <div
                                    v-for="slide in homeHeroSections"
                                    :key="slide.titleKey"
                                    class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                                >
                                    <div>
                                        <h4 class="text-sm font-extrabold text-[#1C1917]">{{ slide.label }}</h4>
                                        <p class="text-[11px] text-[#78716C]">{{ slide.hint }}</p>
                                    </div>

                                    <div>
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label class="text-xs font-semibold text-[#57534E]">Judul (opsional)</label>
                                            <span class="text-[11px] text-[#78716C] tabular-nums">
                                                {{ (drafts[setting.id][slide.titleKey] ?? '').length }}/140
                                            </span>
                                        </div>
                                        <input
                                            v-model="drafts[setting.id][slide.titleKey]"
                                            type="text"
                                            maxlength="140"
                                            :placeholder="slide.titlePlaceholder"
                                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                        />
                                    </div>

                                    <div>
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label class="text-xs font-semibold text-[#57534E]">Deskripsi (opsional)</label>
                                            <span class="text-[11px] text-[#78716C] tabular-nums">
                                                {{ (drafts[setting.id][slide.descKey] ?? '').length }}/400
                                            </span>
                                        </div>
                                        <textarea
                                            v-model="drafts[setting.id][slide.descKey]"
                                            rows="3"
                                            maxlength="400"
                                            :placeholder="slide.descPlaceholder"
                                            class="w-full rounded-xl border border-[#E7E5E4] bg-white p-3 text-sm focus:border-[#065F46] focus:outline-none"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- about_page & mosque_about_page -->
                        <div v-else-if="isAboutKey(setting.key)" class="space-y-4">
                            <div class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-3 text-xs text-[#065F46]">
                                <template v-if="setting.key === 'mosque_about_page'">
                                    Ditampilkan pada tab <strong>Masjid</strong> di halaman publik <strong>/tentang</strong>. Nama masjid, alamat, nomor WhatsApp, dan logo otomatis diambil dari kartu <strong>Profil Organisasi &amp; Logo</strong> di atas.
                                </template>
                                <template v-else>
                                    Ditampilkan pada tab <strong>Remas</strong> di halaman publik <strong>/tentang</strong>. Nama organisasi, alamat, nomor WhatsApp, dan logo otomatis diambil dari kartu <strong>Profil Organisasi &amp; Logo</strong> di atas.
                                </template>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="space-y-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Judul / Headline Halaman</label>
                                        <input
                                            v-model="drafts[setting.id].headline"
                                            type="text"
                                            maxlength="160"
                                            :placeholder="
                                                setting.key === 'mosque_about_page'
                                                    ? 'Contoh: Pusat Ibadah, Ilmu & Kebersamaan Warga'
                                                    : 'Contoh: Bersama Memakmurkan Masjid & Umat'
                                            "
                                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Deskripsi / Sejarah Singkat</label>
                                        <textarea
                                            v-model="drafts[setting.id].history"
                                            rows="5"
                                            :placeholder="
                                                setting.key === 'mosque_about_page'
                                                    ? 'Ceritakan profil singkat dan sejarah berdirinya masjid...'
                                                    : 'Ceritakan profil singkat, sejarah berdiri, dan peran Remas...'
                                            "
                                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Visi</label>
                                        <textarea
                                            v-model="drafts[setting.id].vision"
                                            rows="3"
                                            :placeholder="
                                                setting.key === 'mosque_about_page'
                                                    ? 'Visi utama Takmir / Masjid...'
                                                    : 'Visi utama Remas...'
                                            "
                                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Misi (1 baris = 1 poin)</label>
                                        <textarea
                                            v-model="drafts[setting.id].mission"
                                            rows="5"
                                            placeholder="Menyelenggarakan kajian rutin mingguan&#10;Mengelola zakat & donasi secara transparan&#10;Membina generasi muda masjid"
                                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Link Google Maps (opsional)</label>
                                        <input
                                            v-model="drafts[setting.id].maps_url"
                                            type="url"
                                            placeholder="https://maps.app.goo.gl/..."
                                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                        />
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Instagram (opsional)</label>
                                            <input
                                                v-model="drafts[setting.id].social_instagram"
                                                type="text"
                                                placeholder="@remasarridlo"
                                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                            />
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Email Kontak (opsional)</label>
                                            <input
                                                v-model="drafts[setting.id].email"
                                                type="email"
                                                placeholder="remas@masjidarridlo.id"
                                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Struktur Pengurus + Upload Foto -->
                            <div class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-[#1C1917]">
                                            {{
                                                setting.key === 'mosque_about_page'
                                                    ? 'Susunan Pengurus Takmir Masjid (opsional)'
                                                    : 'Susunan Pengurus Inti Remas (opsional)'
                                            }}
                                        </p>
                                        <p class="text-[11px] text-[#57534E]">
                                            Maksimal 20 baris. Format foto: PNG, JPG, WebP (maks 2 MB). Simpan perubahan daftar pengurus terlebih dahulu sebelum mengunggah atau menghapus foto.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        :disabled="(drafts[setting.id].officers?.length ?? 0) >= 20"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 text-xs font-bold text-[#065F46] disabled:opacity-50"
                                        @click="addOfficer(setting.id)"
                                    >
                                        <Plus class="h-3.5 w-3.5" /> Tambah Pengurus
                                    </button>
                                </div>

                                <div
                                    v-if="hasUnsavedOfficerChanges(setting)"
                                    class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-3.5 py-2.5 text-xs text-[#B45309]"
                                >
                                    Ada perubahan susunan atau data pengurus yang belum disimpan. Klik tombol <strong>Simpan</strong> di kanan bawah kartu ini terlebih dahulu sebelum mengunggah atau menghapus foto agar urutan foto tidak tertukar.
                                </div>

                                <p
                                    v-if="!drafts[setting.id].officers || drafts[setting.id].officers.length === 0"
                                    class="text-xs italic text-[#78716C]"
                                >
                                    Belum ada daftar pengurus yang ditambahkan.
                                </p>

                                <div
                                    v-for="(officer, idx) in drafts[setting.id].officers"
                                    :key="idx"
                                    class="space-y-2 rounded-xl border border-[#E7E5E4] bg-white p-3"
                                >
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                        <!-- Thumbnail Foto -->
                                        <div class="flex shrink-0 items-center gap-2.5">
                                            <div class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-full border border-[#E7E5E4] bg-[#F5F5F4]">
                                                <img
                                                    v-if="officer.photo_url"
                                                    :src="officer.photo_url"
                                                    :alt="officer.name || 'Foto pengurus'"
                                                    class="h-full w-full object-cover"
                                                />
                                                <UserRound v-else class="h-6 w-6 text-[#A8A29E]" />
                                            </div>

                                            <input
                                                :ref="(el) => setOfficerPhotoInputRef(officerPhotoKey(setting.id, Number(idx)), el)"
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                                class="hidden"
                                                @change="onOfficerPhotoChange(setting, Number(idx), $event)"
                                            />

                                            <div class="flex flex-col gap-1">
                                                <button
                                                    v-if="officer.persisted"
                                                    type="button"
                                                    :disabled="
                                                        officerPhotoUploading[officerPhotoKey(setting.id, Number(idx))] ||
                                                        hasUnsavedOfficerChanges(setting)
                                                    "
                                                    class="inline-flex min-h-7 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-[11px] font-semibold text-[#1C1917] disabled:cursor-not-allowed disabled:opacity-50"
                                                    @click="triggerOfficerPhotoPick(setting, Number(idx))"
                                                >
                                                    <ImagePlus class="h-3 w-3" />
                                                    {{
                                                        officerPhotoUploading[officerPhotoKey(setting.id, Number(idx))]
                                                            ? 'Proses...'
                                                            : officer.photo_url
                                                              ? 'Ganti Foto'
                                                              : 'Upload Foto'
                                                    }}
                                                </button>
                                                <span
                                                    v-else
                                                    class="text-[10px] font-medium text-[#B45309]"
                                                >
                                                    Simpan dulu
                                                </span>

                                                <button
                                                    v-if="officer.persisted && officer.photo_url"
                                                    type="button"
                                                    :disabled="
                                                        officerPhotoUploading[officerPhotoKey(setting.id, Number(idx))] ||
                                                        hasUnsavedOfficerChanges(setting)
                                                    "
                                                    class="inline-flex min-h-6 items-center gap-1 rounded-lg px-2 text-[10px] font-bold text-[#B91C1C] hover:bg-[#FEF2F2] disabled:cursor-not-allowed disabled:opacity-50"
                                                    @click="deleteOfficerPhoto(setting, Number(idx))"
                                                >
                                                    <Trash2 class="h-2.5 w-2.5" /> Hapus Foto
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Jabatan & Nama -->
                                        <div class="grid flex-1 gap-2 sm:grid-cols-[1fr_1.3fr_auto]">
                                            <input
                                                v-model="officer.role"
                                                type="text"
                                                maxlength="80"
                                                :placeholder="
                                                    setting.key === 'mosque_about_page'
                                                        ? 'Jabatan (mis. Ketua Takmir)'
                                                        : 'Jabatan (mis. Ketua Remas)'
                                                "
                                                class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                            />
                                            <input
                                                v-model="officer.name"
                                                type="text"
                                                maxlength="120"
                                                placeholder="Nama lengkap"
                                                class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                            />
                                            <button
                                                type="button"
                                                class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 text-[#B91C1C]"
                                                aria-label="Hapus baris pengurus"
                                                @click="removeOfficer(setting.id, Number(idx))"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <p
                                        v-if="officerPhotoErrors[officerPhotoKey(setting.id, Number(idx))]"
                                        class="text-xs font-medium text-[#B91C1C]"
                                    >
                                        {{ officerPhotoErrors[officerPhotoKey(setting.id, Number(idx))] }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- letter_format -->
                        <div v-else-if="setting.key === 'letter_format'" class="space-y-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Template Nomor Surat *</label>
                                <input v-model="drafts[setting.id].template" type="text" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm font-semibold" />
                                <p class="mt-1 text-[11px] text-[#78716C]">
                                    Placeholder: <code>{seq}</code> (wajib), <code>{type}</code>, <code>{month_roman}</code>, <code>{year}</code>
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Aturan Reset Urutan</label>
                                <select v-model="drafts[setting.id].reset_scope" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                                    <option value="year">Gabungan — reset setiap tahun</option>
                                    <option value="year_type">Terpisah — reset setiap tahun per jenis surat</option>
                                </select>
                            </div>
                        </div>

                        <!-- public_board -->
                        <div v-else-if="setting.key === 'public_board'" class="space-y-3">
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Tampilkan Papan Live Publik</p>
                                    <p class="text-xs text-[#57534E]">Matikan jika sedang rekap internal (berlaku untuk Zakat &amp; Qurban)</p>
                                </div>
                                <input v-model="drafts[setting.id].enabled" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Tampilkan Tabel Daftar Muzakki</p>
                                    <p class="text-xs text-[#57534E]">Matikan jika aturan hanya mengizinkan akumulasi total zakat</p>
                                </div>
                                <input v-model="drafts[setting.id].show_muzakki_list" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Tampilkan Daftar Hewan &amp; Peserta Qurban</p>
                                    <p class="text-xs text-[#57534E]">Matikan jika papan publik Idul Adha hanya menampilkan angka ringkasan</p>
                                </div>
                                <input v-model="drafts[setting.id].show_qurban_list" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Durasi Cache (detik, 5–300)</label>
                                <input v-model.number="drafts[setting.id].cache_ttl_seconds" type="number" min="5" max="300" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums" />
                            </div>
                        </div>

                        <!-- qurban_access -->
                        <div v-else-if="setting.key === 'qurban_access'" class="space-y-3">
                            <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs text-[#B45309]">
                                Bawaan tertutup: hanya <strong>System Admin</strong> yang dapat melihat menu dan data Qurban. Aktifkan opsi di bawah jika ingin membuka akses untuk peran lain.
                            </div>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Izinkan Operator</p>
                                    <p class="text-xs text-[#57534E]">Operator dapat membuka menu Qurban serta mengelola hewan &amp; peserta</p>
                                </div>
                                <input v-model="drafts[setting.id].allow_operator" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Izinkan Pengawas (Mode Baca)</p>
                                    <p class="text-xs text-[#57534E]">Pengawas hanya dapat melihat daftar &amp; detail Qurban tanpa izin ubah</p>
                                </div>
                                <input v-model="drafts[setting.id].allow_pengawas" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                        </div>

                        <!-- archive_access -->
                        <div v-else-if="setting.key === 'archive_access'" class="space-y-3">
                            <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs text-[#B45309]">
                                Bawaan tertutup: hanya <strong>System Admin</strong> yang dapat membuka data arsip periode non-aktif di menu <strong>Laporan</strong> (termasuk export CSV &amp; cetak). Aktifkan opsi di bawah jika ingin membuka akses arsip untuk peran lain.
                            </div>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Izinkan Operator</p>
                                    <p class="text-xs text-[#57534E]">Operator dapat melihat arsip periode lama, export CSV, dan mencetak buku besar di menu Laporan</p>
                                </div>
                                <input v-model="drafts[setting.id].allow_operator" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Izinkan Pengawas (Mode Baca)</p>
                                    <p class="text-xs text-[#57534E]">Pengawas dapat melihat arsip periode lama, export CSV, dan mencetak buku besar tanpa izin ubah</p>
                                </div>
                                <input v-model="drafts[setting.id].allow_pengawas" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                        </div>

                        <!-- self_service -->
                        <div v-else-if="setting.key === 'self_service'" class="space-y-3">
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Form Mandiri Zakat / Donasi</p>
                                    <p class="text-xs text-[#57534E]">Izinkan warga mengajukan dari /ajukan-zakat</p>
                                </div>
                                <input v-model="drafts[setting.id].zakat_enabled" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#B45309]">Izinkan Pengajuan Zakat Beras Mandiri</p>
                                    <p class="text-xs text-[#57534E]">Matikan sementara jika serah terima beras khusus langsung di meja panitia</p>
                                </div>
                                <input v-model="drafts[setting.id].zakat_rice_enabled" type="checkbox" class="h-5 w-5 rounded accent-[#D97706]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Form Mandiri Donatur Takjil</p>
                                    <p class="text-xs text-[#57534E]">Izinkan warga mendaftar dari /jadwal-takjil</p>
                                </div>
                                <input v-model="drafts[setting.id].takjil_enabled" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#065F46]">Form Mandiri Qurban</p>
                                    <p class="text-xs text-[#57534E]">Izinkan warga mendaftar qurban dari /ajukan-qurban saat periode Idul Adha aktif</p>
                                </div>
                                <input v-model="drafts[setting.id].qurban_enabled" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                            </label>
                        </div>

                        <!-- payment_qris -->
                        <div v-else-if="setting.key === 'payment_qris'" class="grid gap-5 md:grid-cols-2">
                            <div class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Foto QRIS Statis (Zakat)</p>
                                    <p class="text-[11px] text-[#57534E]">PNG, JPG, atau WebP • Maks 2 MB (tanpa SVG). Tampil di atas rincian form /ajukan-zakat.</p>
                                </div>

                                <div v-if="activeQrisDisplay(setting.key)" class="relative mx-auto w-fit overflow-hidden rounded-xl border border-[#E7E5E4] bg-white p-2">
                                    <img :src="activeQrisDisplay(setting.key)!" alt="QRIS Zakat Masjid / Remas" class="h-48 w-48 object-contain" />
                                    <button
                                        type="button"
                                        class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-lg bg-[#1C1917]/80 px-2 py-1 text-[10px] font-bold text-white"
                                        @click="openQrisZoom(setting.key, 'Pratinjau QRIS Zakat')"
                                    >
                                        <ZoomIn class="h-3 w-3" /> Perbesar
                                    </button>
                                </div>
                                <div v-else class="flex h-36 flex-col items-center justify-center rounded-xl border border-dashed border-[#E7E5E4] bg-white text-center">
                                    <QrCode class="mb-1.5 h-8 w-8 text-[#78716C]" />
                                    <p class="text-xs font-semibold text-[#57534E]">Belum ada foto QRIS Zakat yang diunggah</p>
                                </div>

                                <p v-if="qrisPreviews[setting.key]" class="text-[11px] font-semibold text-[#065F46]">
                                    Pratinjau gambar baru — klik "Simpan QRIS" untuk menerapkan.
                                </p>

                                <input
                                    :ref="(el) => setQrisInputRef(setting.key, el)"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="hidden"
                                    @change="onQrisFileChange(setting.key, $event)"
                                />

                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917]"
                                        @click="qrisInputRefs[setting.key]?.click()"
                                    >
                                        <ImagePlus class="h-3.5 w-3.5" />
                                        {{ savedQrisUrl(setting.key) || qrisPreviews[setting.key] ? 'Ganti Foto QRIS' : 'Pilih Foto QRIS' }}
                                    </button>

                                    <button
                                        v-if="qrisFiles[setting.key]"
                                        type="button"
                                        :disabled="qrisUploading[setting.key]"
                                        class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-3 text-xs font-bold disabled:opacity-60"
                                        @click="uploadQris(setting)"
                                    >
                                        <Upload class="h-3.5 w-3.5" />
                                        {{ qrisUploading[setting.key] ? 'Mengunggah...' : 'Simpan QRIS' }}
                                    </button>

                                    <button
                                        v-if="qrisFiles[setting.key]"
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#57534E]"
                                        @click="clearQrisPreview(setting.key)"
                                    >
                                        Batal
                                    </button>

                                    <button
                                        v-if="savedQrisUrl(setting.key) && !qrisFiles[setting.key]"
                                        type="button"
                                        :disabled="qrisUploading[setting.key]"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-bold text-[#B91C1C] disabled:opacity-60"
                                        @click="deleteQris(setting)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" /> Hapus Foto
                                    </button>
                                </div>

                                <p v-if="qrisErrors[setting.key]" class="text-xs font-medium text-[#B91C1C]">
                                    {{ qrisErrors[setting.key] }}
                                </p>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Label / Nama Merchant QRIS (opsional)</label>
                                    <input
                                        v-model="drafts[setting.id].qris_label"
                                        type="text"
                                        placeholder="Contoh: QRIS Infaq & Zakat Masjid Ar-Ridlo"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Info Rekening Cadangan (opsional)</label>
                                    <textarea
                                        v-model="drafts[setting.id].bank_account_info"
                                        rows="5"
                                        placeholder="Contoh: BSI 7123456789 a.n. Takmir Masjid Ar-Ridlo"
                                        class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                    />
                                    <p class="mt-1 text-[11px] text-[#78716C]">
                                        Teks di atas disimpan menggunakan tombol <strong>Simpan</strong> di kanan bawah kartu ini.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- qurban_payment_qris -->
                        <div v-else-if="setting.key === 'qurban_payment_qris'" class="grid gap-5 md:grid-cols-2">
                            <div class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Foto QRIS Khusus Qurban</p>
                                    <p class="text-[11px] text-[#57534E]">PNG, JPG, atau WebP • Maks 2 MB (tanpa SVG). Tampil di halaman pendaftaran /ajukan-qurban.</p>
                                </div>

                                <div v-if="activeQrisDisplay(setting.key)" class="relative mx-auto w-fit overflow-hidden rounded-xl border border-[#E7E5E4] bg-white p-2">
                                    <img :src="activeQrisDisplay(setting.key)!" alt="QRIS Qurban Masjid / Remas" class="h-48 w-48 object-contain" />
                                    <button
                                        type="button"
                                        class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-lg bg-[#1C1917]/80 px-2 py-1 text-[10px] font-bold text-white"
                                        @click="openQrisZoom(setting.key, 'Pratinjau QRIS Qurban')"
                                    >
                                        <ZoomIn class="h-3 w-3" /> Perbesar
                                    </button>
                                </div>
                                <div v-else class="flex h-36 flex-col items-center justify-center rounded-xl border border-dashed border-[#E7E5E4] bg-white text-center">
                                    <QrCode class="mb-1.5 h-8 w-8 text-[#78716C]" />
                                    <p class="text-xs font-semibold text-[#57534E]">Belum ada foto QRIS Qurban yang diunggah</p>
                                </div>

                                <p v-if="qrisPreviews[setting.key]" class="text-[11px] font-semibold text-[#065F46]">
                                    Pratinjau gambar baru — klik "Simpan QRIS" untuk menerapkan.
                                </p>

                                <input
                                    :ref="(el) => setQrisInputRef(setting.key, el)"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="hidden"
                                    @change="onQrisFileChange(setting.key, $event)"
                                />

                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917]"
                                        @click="qrisInputRefs[setting.key]?.click()"
                                    >
                                        <ImagePlus class="h-3.5 w-3.5" />
                                        {{ savedQrisUrl(setting.key) || qrisPreviews[setting.key] ? 'Ganti Foto QRIS' : 'Pilih Foto QRIS' }}
                                    </button>

                                    <button
                                        v-if="qrisFiles[setting.key]"
                                        type="button"
                                        :disabled="qrisUploading[setting.key]"
                                        class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-3 text-xs font-bold disabled:opacity-60"
                                        @click="uploadQris(setting)"
                                    >
                                        <Upload class="h-3.5 w-3.5" />
                                        {{ qrisUploading[setting.key] ? 'Mengunggah...' : 'Simpan QRIS' }}
                                    </button>

                                    <button
                                        v-if="qrisFiles[setting.key]"
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#57534E]"
                                        @click="clearQrisPreview(setting.key)"
                                    >
                                        Batal
                                    </button>

                                    <button
                                        v-if="savedQrisUrl(setting.key) && !qrisFiles[setting.key]"
                                        type="button"
                                        :disabled="qrisUploading[setting.key]"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-bold text-[#B91C1C] disabled:opacity-60"
                                        @click="deleteQris(setting)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" /> Hapus Foto
                                    </button>
                                </div>

                                <p v-if="qrisErrors[setting.key]" class="text-xs font-medium text-[#B91C1C]">
                                    {{ qrisErrors[setting.key] }}
                                </p>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Label / Nama Merchant QRIS Qurban (opsional)</label>
                                    <input
                                        v-model="drafts[setting.id].qris_label"
                                        type="text"
                                        placeholder="Contoh: QRIS Panitia Qurban Masjid Ar-Ridlo"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Info Rekening Cadangan Qurban (opsional)</label>
                                    <textarea
                                        v-model="drafts[setting.id].bank_account_info"
                                        rows="3"
                                        placeholder="Contoh: BSI 7123456790 a.n. Panitia Qurban Masjid Ar-Ridlo"
                                        class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                    />
                                </div>

                                <div class="flex items-start gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-3 text-xs text-[#065F46]">
                                    <Info class="mt-0.5 h-4 w-4 shrink-0" />
                                    <span>
                                        Nominal <strong>Minimal DP</strong> sekarang diatur per varian hewan di menu <strong>Periode</strong> (saat membuat atau mengedit periode Idul Adha).
                                    </span>
                                </div>

                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                    <div>
                                        <p class="text-sm font-bold text-[#1C1917]">Izinkan Bayar di Tempat</p>
                                        <p class="text-xs text-[#57534E]">Jamaah dapat memilih bayar langsung ke panitia tanpa wajib upload bukti transfer</p>
                                    </div>
                                    <input v-model="drafts[setting.id].allow_on_site_payment" type="checkbox" class="h-5 w-5 rounded accent-[#065F46]" />
                                </label>

                                <p class="text-[11px] text-[#78716C]">
                                    Perubahan teks dan opsi bayar di tempat disimpan melalui tombol <strong>Simpan</strong> di kanan bawah kartu ini.
                                </p>
                            </div>
                        </div>

                        <!-- Fallback JSON -->
                        <div v-else>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nilai JSON</label>
                            <textarea v-model="rawJsonDrafts[setting.id]" rows="5" class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 font-mono text-xs" />
                        </div>

                        <p v-if="localErrors[setting.id]" class="text-xs font-medium text-[#B91C1C]">
                            {{ localErrors[setting.id] }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#E7E5E4] pt-3">
                        <p class="text-[11px] text-[#78716C] tabular-nums">
                            Diubah: {{ formatDateTime(setting.updated_at) }}
                            <template v-if="setting.updater"> • {{ setting.updater.name }}</template>
                        </p>
                        <button
                            type="button"
                            :disabled="savingId === setting.id"
                            class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-4 text-xs font-bold disabled:opacity-60"
                            @click="saveSetting(setting)"
                        >
                            <Save class="h-3.5 w-3.5" />
                            {{ savingId === setting.id ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <!-- Zoom Modal QRIS -->
        <div v-if="zoomedQris" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/75" @click="zoomedQris = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#E7E5E4] bg-white p-4 shadow-xl">
                <div class="mb-3 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-[#1C1917]">{{ zoomedQris.title }}</p>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="zoomedQris = null"><X class="h-5 w-5" /></button>
                </div>
                <img :src="zoomedQris.url" :alt="zoomedQris.title" class="w-full rounded-xl bg-white object-contain" />
            </div>
        </div>
    </StaffLayout>
</template>