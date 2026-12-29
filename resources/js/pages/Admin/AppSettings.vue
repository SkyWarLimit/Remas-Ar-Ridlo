<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Save, Settings } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import LogoSettingsCard from '@/components/remas/LogoSettingsCard.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime } from '@/lib/format';

interface AppSettingItem {
    id: number;
    key: string;
    value: Record<string, any>;
    description: string | null;
    updated_at: string;
    updater: { id: number; name: string } | null;
}

const props = defineProps<{
    settings: AppSettingItem[];
}>();

const orgProfileSettingId = computed(
    () => props.settings.find((item) => item.key === 'org_profile')?.id ?? null,
);

const keyTitles: Record<string, string> = {
    org_profile: 'Profil Organisasi & Masjid',
    letter_format: 'Format Penomoran Surat',
    public_board: 'Papan Rekap Zakat Live',
    self_service: 'Layanan Mandiri Warga',
};

const drafts = reactive<Record<number, any>>({});
const rawJsonDrafts = reactive<Record<number, string>>({});
const savingId = ref<number | null>(null);
const localErrors = reactive<Record<number, string>>({});

props.settings.forEach((s) => {
    drafts[s.id] = JSON.parse(JSON.stringify(s.value ?? {}));
    if (!keyTitles[s.key]) {
        rawJsonDrafts[s.id] = JSON.stringify(s.value ?? {}, null, 2);
    }
});

const saveSetting = (setting: AppSettingItem) => {
    localErrors[setting.id] = '';
    let payloadValue = drafts[setting.id];

    if (!keyTitles[setting.key]) {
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
                >
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3 border-b border-[#E7E5E4] pb-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <Settings class="h-4 w-4 text-[#065F46]" />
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
                                <input
                                    v-model="drafts[setting.id].organization_name"
                                    type="text"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Masjid *</label>
                                <input
                                    v-model="drafts[setting.id].mosque_name"
                                    type="text"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Alamat</label>
                                <textarea
                                    v-model="drafts[setting.id].address"
                                    rows="2"
                                    class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">No. WhatsApp Panitia</label>
                                <input
                                    v-model="drafts[setting.id].whatsapp_committee"
                                    type="text"
                                    placeholder="6281234567890"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                                />
                            </div>
                        </div>

                        <!-- letter_format -->
                        <div v-else-if="setting.key === 'letter_format'" class="space-y-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Template Nomor Surat *</label>
                                <input
                                    v-model="drafts[setting.id].template"
                                    type="text"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm font-semibold"
                                />
                                <p class="mt-1 text-[11px] text-[#78716C]">
                                    Placeholder: <code>{seq}</code> (wajib), <code>{type}</code>, <code>{month_roman}</code>, <code>{year}</code>
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Aturan Reset Urutan</label>
                                <select
                                    v-model="drafts[setting.id].reset_scope"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                >
                                    <option value="year">Gabungan — reset setiap tahun</option>
                                    <option value="year_type">Terpisah — reset setiap tahun per jenis surat</option>
                                </select>
                            </div>
                        </div>

                        <!-- public_board -->
                        <div v-else-if="setting.key === 'public_board'" class="space-y-3">
                            <label class="flex cursor-pointer items-center justify-between rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Tampilkan Papan Live Publik</p>
                                    <p class="text-xs text-[#57534E]">Matikan jika sedang rekap internal</p>
                                </div>
                                <input
                                    v-model="drafts[setting.id].enabled"
                                    type="checkbox"
                                    class="h-5 w-5 rounded accent-[#065F46]"
                                />
                            </label>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Durasi Cache (detik, 5–300)</label>
                                <input
                                    v-model.number="drafts[setting.id].cache_ttl_seconds"
                                    type="number"
                                    min="5"
                                    max="300"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                                />
                            </div>
                        </div>

                        <!-- self_service -->
                        <div v-else-if="setting.key === 'self_service'" class="space-y-3">
                            <label class="flex cursor-pointer items-center justify-between rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Form Mandiri Zakat / Donasi</p>
                                    <p class="text-xs text-[#57534E]">Izinkan warga mengajukan dari /ajukan-zakat</p>
                                </div>
                                <input
                                    v-model="drafts[setting.id].zakat_enabled"
                                    type="checkbox"
                                    class="h-5 w-5 rounded accent-[#065F46]"
                                />
                            </label>
                            <label class="flex cursor-pointer items-center justify-between rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Form Mandiri Donatur Takjil</p>
                                    <p class="text-xs text-[#57534E]">Izinkan warga mendaftar dari /jadwal-takjil</p>
                                </div>
                                <input
                                    v-model="drafts[setting.id].takjil_enabled"
                                    type="checkbox"
                                    class="h-5 w-5 rounded accent-[#065F46]"
                                />
                            </label>
                        </div>

                        <!-- Fallback JSON -->
                        <div v-else>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nilai JSON</label>
                            <textarea
                                v-model="rawJsonDrafts[setting.id]"
                                rows="5"
                                class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 font-mono text-xs"
                            />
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
    </StaffLayout>
</template>