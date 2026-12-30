<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarRange,
    CheckCircle2,
    Pencil,
    Plus,
    PowerOff,
    Sparkles,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDate, formatKg, formatRupiah } from '@/lib/format';

interface QurbanVariantPrice {
    whole_price: number | null;
    share_price?: number | null;
    min_dp?: number | null;
}

interface QurbanCustomVariant {
    key: string | null;
    name: string;
    animal_kind: 'sapi' | 'kambing' | 'domba';
    max_shares: number;
    whole_price: number | null;
    share_price: number | null;
    min_dp: number | null;
}

interface PeriodSettings {
    beras_per_jiwa_kg?: number | null;
    uang_per_jiwa?: number | null;
    fidyah_per_hari?: number | null;
    qurban_prices?: {
        sapi_hitam?: QurbanVariantPrice;
        sapi_coklat?: QurbanVariantPrice;
        kambing?: { whole_price: number | null; min_dp?: number | null };
    };
    qurban_custom_variants?: QurbanCustomVariant[];
}

interface PeriodItem {
    id: number;
    name: string;
    type: string;
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
    settings: PeriodSettings | null;
    zakat_transactions_count: number;
    takjil_donations_count: number;
    qurban_animals_count?: number;
    letters_count: number;
    events_count: number;
}

interface AutoSuggestItem {
    source_period_name: string | null;
    name: string;
    start_date: string | null;
    end_date: string | null;
    settings: PeriodSettings;
}

const props = defineProps<{
    periods: PeriodItem[];
    periodTypes: Array<{ value: string; label: string }>;
    autoSuggest?: Record<string, AutoSuggestItem>;
    canManage: boolean;
}>();

const typeLabel = (val: string) => props.periodTypes.find((t) => t.value === val)?.label ?? val;
const toDateInput = (val: string | null | undefined) => (val ? String(val).slice(0, 10) : '');
const toNullableNum = (val: unknown): number | null => {
    if (val === null || val === undefined || val === '') return null;
    const n = Number(val);
    return Number.isFinite(n) ? n : null;
};
const hasValue = (val: number | null | undefined): val is number =>
    val !== null && val !== undefined && Number.isFinite(Number(val));
const formatMinDp = (val: number | null | undefined, isShare: boolean): string => {
    if (!hasValue(val)) return '—';
    const num = Number(val);
    if (num <= 0) return 'Tanpa min. DP';
    return `Min. DP ${formatRupiah(num)}${isShare ? '/bag' : '/ekor'}`;
};
const formatPriceOrDash = (val: number | null | undefined): string =>
    hasValue(val) ? formatRupiah(Number(val)) : '—';

const modalOpen = ref(false);
const editingItem = ref<PeriodItem | null>(null);

const defaultSettings = () => ({
    beras_per_jiwa_kg: 2.5 as number | null,
    uang_per_jiwa: 45000 as number | null,
    fidyah_per_hari: 30000 as number | null,
    qurban_prices: {
        sapi_hitam: {
            whole_price: null as number | null,
            share_price: null as number | null,
            min_dp: null as number | null,
        },
        sapi_coklat: {
            whole_price: null as number | null,
            share_price: null as number | null,
            min_dp: null as number | null,
        },
        kambing: {
            whole_price: null as number | null,
            min_dp: null as number | null,
        },
    },
    qurban_custom_variants: [] as QurbanCustomVariant[],
});

const hydrateSettings = (source: PeriodSettings | null | undefined) => {
    const base = defaultSettings();
    if (!source) return base;

    return {
        beras_per_jiwa_kg: toNullableNum(source.beras_per_jiwa_kg ?? base.beras_per_jiwa_kg),
        uang_per_jiwa: toNullableNum(source.uang_per_jiwa ?? base.uang_per_jiwa),
        fidyah_per_hari: toNullableNum(source.fidyah_per_hari ?? base.fidyah_per_hari),
        qurban_prices: {
            sapi_hitam: {
                whole_price: toNullableNum(source.qurban_prices?.sapi_hitam?.whole_price),
                share_price: toNullableNum(source.qurban_prices?.sapi_hitam?.share_price),
                min_dp: toNullableNum(source.qurban_prices?.sapi_hitam?.min_dp),
            },
            sapi_coklat: {
                whole_price: toNullableNum(source.qurban_prices?.sapi_coklat?.whole_price),
                share_price: toNullableNum(source.qurban_prices?.sapi_coklat?.share_price),
                min_dp: toNullableNum(source.qurban_prices?.sapi_coklat?.min_dp),
            },
            kambing: {
                whole_price: toNullableNum(source.qurban_prices?.kambing?.whole_price),
                min_dp: toNullableNum(source.qurban_prices?.kambing?.min_dp),
            },
        },
        qurban_custom_variants: Array.isArray(source.qurban_custom_variants)
            ? source.qurban_custom_variants.map((v) => {
                  const animalKind: 'sapi' | 'kambing' | 'domba' = ['sapi', 'kambing', 'domba'].includes(v.animal_kind)
                      ? v.animal_kind
                      : 'sapi';
                  const maxShares =
                      animalKind === 'sapi'
                          ? Math.max(1, Math.min(20, Number(v.max_shares ?? 7) || 7))
                          : 1;

                  return {
                      key: v.key ?? null,
                      name: String(v.name ?? ''),
                      animal_kind: animalKind,
                      max_shares: maxShares,
                      whole_price: toNullableNum(v.whole_price),
                      share_price: maxShares > 1 ? toNullableNum(v.share_price) : null,
                      min_dp: toNullableNum(v.min_dp),
                  };
              })
            : [],
    };
};

const form = useForm({
    name: '',
    type: props.periodTypes[0]?.value ?? 'ramadan',
    start_date: '',
    end_date: '',
    is_active: false,
    settings: defaultSettings(),
});

const currentSuggestion = computed<AutoSuggestItem | null>(() => {
    if (editingItem.value) return null;
    return props.autoSuggest?.[form.type] ?? null;
});

const applyAutoSuggest = (typeVal: string) => {
    const suggestion = props.autoSuggest?.[typeVal];
    if (!suggestion) {
        form.name = '';
        form.start_date = '';
        form.end_date = '';
        form.settings = defaultSettings();
        return;
    }

    form.name = suggestion.name ?? '';
    form.start_date = toDateInput(suggestion.start_date);
    form.end_date = toDateInput(suggestion.end_date);
    form.settings = hydrateSettings(suggestion.settings);
};

const onTypeChange = () => {
    if (!editingItem.value) {
        applyAutoSuggest(form.type);
    }
};

const openCreate = () => {
    editingItem.value = null;
    form.reset();
    form.clearErrors();
    const initialType = props.periodTypes[0]?.value ?? 'ramadan';
    form.type = initialType;
    form.is_active = props.periods.length === 0;
    applyAutoSuggest(initialType);
    modalOpen.value = true;
};

const openEdit = (item: PeriodItem) => {
    editingItem.value = item;
    form.clearErrors();
    form.name = item.name;
    form.type = item.type;
    form.start_date = toDateInput(item.start_date);
    form.end_date = toDateInput(item.end_date);
    form.is_active = item.is_active;
    form.settings = hydrateSettings(item.settings);
    modalOpen.value = true;
};

const addCustomVariant = () => {
    if (form.settings.qurban_custom_variants.length >= 20) return;
    form.settings.qurban_custom_variants.push({
        key: null,
        name: '',
        animal_kind: 'domba',
        max_shares: 1,
        whole_price: null,
        share_price: null,
        min_dp: null,
    });
};

const removeCustomVariant = (index: number) => {
    form.settings.qurban_custom_variants.splice(index, 1);
};

const onVariantKindChange = (variant: QurbanCustomVariant) => {
    if (variant.animal_kind === 'sapi' && variant.max_shares < 2) {
        variant.max_shares = 7;
    } else if (variant.animal_kind !== 'sapi') {
        variant.max_shares = 1;
        variant.share_price = null;
    }
};

const errorsMap = computed(() => form.errors as Record<string, string>);
const firstErrorMessage = computed(() => Object.values(errorsMap.value)[0] ?? null);

const submitForm = () => {
    const cleanTransform = (data: ReturnType<typeof form.data>) => {
        if (data.type === 'idul_adha') {
            // Tidak memfilter baris nama kosong agar indeks error validasi tetap 1:1 dengan UI.
            const customVariants = (data.settings.qurban_custom_variants ?? []).map((v) => {
                const maxShares =
                    v.animal_kind === 'sapi'
                        ? Math.max(1, Math.min(20, Number(v.max_shares) || 7))
                        : 1;
                return {
                    key: v.key || null,
                    name: String(v.name ?? '').trim(),
                    animal_kind: v.animal_kind,
                    max_shares: maxShares,
                    whole_price: toNullableNum(v.whole_price),
                    share_price: maxShares > 1 ? toNullableNum(v.share_price) : null,
                    min_dp: toNullableNum(v.min_dp),
                };
            });

            return {
                name: data.name,
                type: data.type,
                start_date: data.start_date || null,
                end_date: data.end_date || null,
                is_active: data.is_active,
                settings: {
                    qurban_prices: {
                        sapi_hitam: {
                            whole_price: toNullableNum(data.settings.qurban_prices.sapi_hitam.whole_price),
                            share_price: toNullableNum(data.settings.qurban_prices.sapi_hitam.share_price),
                            min_dp: toNullableNum(data.settings.qurban_prices.sapi_hitam.min_dp),
                        },
                        sapi_coklat: {
                            whole_price: toNullableNum(data.settings.qurban_prices.sapi_coklat.whole_price),
                            share_price: toNullableNum(data.settings.qurban_prices.sapi_coklat.share_price),
                            min_dp: toNullableNum(data.settings.qurban_prices.sapi_coklat.min_dp),
                        },
                        kambing: {
                            whole_price: toNullableNum(data.settings.qurban_prices.kambing.whole_price),
                            min_dp: toNullableNum(data.settings.qurban_prices.kambing.min_dp),
                        },
                    },
                    qurban_custom_variants: customVariants,
                },
            };
        }

        return {
            name: data.name,
            type: data.type,
            start_date: data.start_date || null,
            end_date: data.end_date || null,
            is_active: data.is_active,
            settings: {
                beras_per_jiwa_kg: toNullableNum(data.settings.beras_per_jiwa_kg),
                uang_per_jiwa: toNullableNum(data.settings.uang_per_jiwa),
                fidyah_per_hari: toNullableNum(data.settings.fidyah_per_hari),
            },
        };
    };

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

const deactivatePeriod = (item: PeriodItem) => {
    if (
        !confirm(
            `Nonaktifkan periode "${item.name}"? Sistem akan masuk ke mode di luar periode (off-season).`,
        )
    ) {
        return;
    }
    router.post(`/periode/${item.id}/deactivate`, {}, { preserveScroll: true });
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

const hasAnyQurbanStandardConfig = (item: PeriodItem) => {
    const p = item.settings?.qurban_prices;
    if (!p) return false;
    return (
        hasValue(p.sapi_hitam?.whole_price) ||
        hasValue(p.sapi_hitam?.share_price) ||
        hasValue(p.sapi_hitam?.min_dp) ||
        hasValue(p.sapi_coklat?.whole_price) ||
        hasValue(p.sapi_coklat?.share_price) ||
        hasValue(p.sapi_coklat?.min_dp) ||
        hasValue(p.kambing?.whole_price) ||
        hasValue(p.kambing?.min_dp)
    );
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
                        Atur periode aktif (Ramadan atau Idul Adha) beserta nominal standar zakat atau harga &amp; minimal DP varian qurban.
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

                        <!-- Harga & Minimal DP Qurban (Khusus Idul Adha) -->
                        <div v-else class="space-y-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]/60 p-3 text-xs">
                            <p class="text-[10px] font-bold text-[#065F46] uppercase">Standar Harga &amp; Minimal DP Qurban</p>
                            <div v-if="hasAnyQurbanStandardConfig(item)" class="grid gap-2 text-[#1C1917] tabular-nums">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-semibold">Sapi Hitam</span>
                                    <div class="text-right">
                                        <div>
                                            {{ formatPriceOrDash(item.settings?.qurban_prices?.sapi_hitam?.whole_price) }}
                                            <template v-if="hasValue(item.settings?.qurban_prices?.sapi_hitam?.share_price)">
                                                <span class="text-[#78716C]"> • </span>
                                                <span class="text-[#065F46]">
                                                    {{ formatPriceOrDash(item.settings?.qurban_prices?.sapi_hitam?.share_price) }}/bag
                                                </span>
                                            </template>
                                        </div>
                                        <p
                                            v-if="hasValue(item.settings?.qurban_prices?.sapi_hitam?.min_dp)"
                                            class="text-[11px] font-semibold text-[#B45309]"
                                        >
                                            {{ formatMinDp(item.settings?.qurban_prices?.sapi_hitam?.min_dp, true) }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-semibold">Sapi Coklat</span>
                                    <div class="text-right">
                                        <div>
                                            {{ formatPriceOrDash(item.settings?.qurban_prices?.sapi_coklat?.whole_price) }}
                                            <template v-if="hasValue(item.settings?.qurban_prices?.sapi_coklat?.share_price)">
                                                <span class="text-[#78716C]"> • </span>
                                                <span class="text-[#065F46]">
                                                    {{ formatPriceOrDash(item.settings?.qurban_prices?.sapi_coklat?.share_price) }}/bag
                                                </span>
                                            </template>
                                        </div>
                                        <p
                                            v-if="hasValue(item.settings?.qurban_prices?.sapi_coklat?.min_dp)"
                                            class="text-[11px] font-semibold text-[#B45309]"
                                        >
                                            {{ formatMinDp(item.settings?.qurban_prices?.sapi_coklat?.min_dp, true) }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-semibold">Kambing</span>
                                    <div class="text-right">
                                        <div>{{ formatPriceOrDash(item.settings?.qurban_prices?.kambing?.whole_price) }}</div>
                                        <p
                                            v-if="hasValue(item.settings?.qurban_prices?.kambing?.min_dp)"
                                            class="text-[11px] font-semibold text-[#B45309]"
                                        >
                                            {{ formatMinDp(item.settings?.qurban_prices?.kambing?.min_dp, false) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <p v-else class="text-[#065F46]/90">
                                Belum ada harga atau minimal DP standar yang diisi. Klik <strong>Edit</strong> untuk mengatur varian hewan.
                            </p>

                            <div
                                v-if="item.settings?.qurban_custom_variants && item.settings.qurban_custom_variants.length > 0"
                                class="border-t border-[#A7F3D0] pt-2"
                            >
                                <p class="text-[10px] font-bold text-[#065F46] uppercase">
                                    Varian Tambahan ({{ item.settings.qurban_custom_variants.length }})
                                </p>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="(v, idx) in item.settings.qurban_custom_variants"
                                        :key="v.key ?? idx"
                                        class="inline-flex flex-wrap items-center gap-1 rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-[#1C1917] ring-1 ring-[#A7F3D0]"
                                    >
                                        <span>{{ v.name }} ({{ v.max_shares }} slot)</span>
                                        <span v-if="hasValue(v.min_dp)" class="text-[#B45309] tabular-nums">
                                            • {{ formatMinDp(v.min_dp, v.max_shares > 1) }}
                                        </span>
                                    </span>
                                </div>
                            </div>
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
                            v-else
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-3 text-xs font-bold text-[#B45309] hover:bg-[#FEF3C7]"
                            @click="deactivatePeriod(item)"
                        >
                            <PowerOff class="h-3.5 w-3.5" /> Nonaktifkan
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
            <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">
                        {{ editingItem ? 'Edit Periode' : 'Tambah Periode Baru' }}
                    </h3>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]"
                        aria-label="Tutup modal"
                        @click="modalOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" novalidate @submit.prevent="submitForm">
                    <!-- Ringkasan Error Validasi -->
                    <div
                        v-if="form.hasErrors && firstErrorMessage"
                        class="flex items-start gap-2 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs font-medium text-[#B91C1C]"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>Periksa kembali input Anda: {{ firstErrorMessage }}</span>
                    </div>

                    <!-- Banner Auto-Suggest (khusus create) -->
                    <div
                        v-if="currentSuggestion?.source_period_name"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#065F46]"
                    >
                        <p class="flex items-center gap-1.5">
                            <Sparkles class="h-3.5 w-3.5 shrink-0" />
                            <span>
                                Diisi otomatis dari referensi <strong>{{ currentSuggestion.source_period_name }}</strong> (+1 tahun).
                            </span>
                        </p>
                        <button
                            type="button"
                            class="font-bold underline hover:no-underline"
                            @click="applyAutoSuggest(form.type)"
                        >
                            Terapkan ulang
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tipe Periode *</label>
                            <select
                                v-model="form.type"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                                @change="onTypeChange"
                            >
                                <option v-for="t in periodTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                            </select>
                            <p v-if="form.errors.type" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.type }}</p>
                        </div>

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
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Mulai</label>
                            <input
                                v-model="form.start_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                            />
                            <p v-if="form.errors.start_date" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.start_date }}</p>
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

                    <p v-if="errorsMap['settings']" class="text-xs text-[#B91C1C]">{{ errorsMap['settings'] }}</p>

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
                                    min="0.01"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                />
                                <p v-if="errorsMap['settings.beras_per_jiwa_kg']" class="mt-1 text-[11px] text-[#B91C1C]">
                                    {{ errorsMap['settings.beras_per_jiwa_kg'] }}
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-[#57534E]">Uang/Jiwa (Rp)</label>
                                <input
                                    v-model.number="form.settings.uang_per_jiwa"
                                    type="number"
                                    step="1"
                                    min="1000"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                />
                                <p v-if="errorsMap['settings.uang_per_jiwa']" class="mt-1 text-[11px] text-[#B91C1C]">
                                    {{ errorsMap['settings.uang_per_jiwa'] }}
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-[#57534E]">Fidyah/Hari (Rp)</label>
                                <input
                                    v-model.number="form.settings.fidyah_per_hari"
                                    type="number"
                                    step="1"
                                    min="1000"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                />
                                <p v-if="errorsMap['settings.fidyah_per_hari']" class="mt-1 text-[11px] text-[#B91C1C]">
                                    {{ errorsMap['settings.fidyah_per_hari'] }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Khusus Idul Adha -->
                    <div v-else class="space-y-4 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]/40 p-4">
                        <div>
                            <p class="text-xs font-bold text-[#065F46] uppercase">Harga &amp; Minimal DP — 3 Varian Standar (Opsional)</p>
                            <p class="mt-0.5 text-[11px] text-[#57534E]">
                                Minimal harga Rp100.000/ekor dan Rp10.000/bagian. Minimal DP dihitung <strong>per bagian</strong> untuk sapi patungan (otomatis dikali slot saat 1 ekor utuh) dan <strong>per ekor</strong> untuk kambing/domba. Isi <strong>0</strong> untuk tanpa batas minimal DP; kosongkan jika ingin memakai fallback default lama.
                            </p>
                        </div>

                        <div class="grid gap-3">
                            <!-- Sapi Hitam -->
                            <div class="space-y-2 rounded-xl border border-[#E7E5E4] bg-white p-3">
                                <p class="text-xs font-bold text-[#1C1917]">Sapi Hitam</p>
                                <div class="grid gap-2 sm:grid-cols-3">
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga 1 Ekor (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.sapi_hitam.whole_price"
                                            type="number"
                                            min="100000"
                                            step="1"
                                            placeholder="mis. 21000000"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.sapi_hitam.whole_price']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.sapi_hitam.whole_price'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga Patungan / Bag (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.sapi_hitam.share_price"
                                            type="number"
                                            min="10000"
                                            step="1"
                                            placeholder="mis. 3000000"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.sapi_hitam.share_price']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.sapi_hitam.share_price'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#B45309]">Min. DP / Bagian (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.sapi_hitam.min_dp"
                                            type="number"
                                            min="0"
                                            step="1"
                                            placeholder="0 = bebas"
                                            class="min-h-9 w-full rounded-lg border border-[#FDE68A] bg-[#FFFBEB]/50 px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.sapi_hitam.min_dp']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.sapi_hitam.min_dp'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Sapi Coklat -->
                            <div class="space-y-2 rounded-xl border border-[#E7E5E4] bg-white p-3">
                                <p class="text-xs font-bold text-[#1C1917]">Sapi Coklat</p>
                                <div class="grid gap-2 sm:grid-cols-3">
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga 1 Ekor (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.sapi_coklat.whole_price"
                                            type="number"
                                            min="100000"
                                            step="1"
                                            placeholder="mis. 24500000"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.sapi_coklat.whole_price']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.sapi_coklat.whole_price'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga Patungan / Bag (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.sapi_coklat.share_price"
                                            type="number"
                                            min="10000"
                                            step="1"
                                            placeholder="mis. 3500000"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.sapi_coklat.share_price']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.sapi_coklat.share_price'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#B45309]">Min. DP / Bagian (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.sapi_coklat.min_dp"
                                            type="number"
                                            min="0"
                                            step="1"
                                            placeholder="0 = bebas"
                                            class="min-h-9 w-full rounded-lg border border-[#FDE68A] bg-[#FFFBEB]/50 px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.sapi_coklat.min_dp']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.sapi_coklat.min_dp'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Kambing -->
                            <div class="space-y-2 rounded-xl border border-[#E7E5E4] bg-white p-3">
                                <p class="text-xs font-bold text-[#1C1917]">Kambing</p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga 1 Ekor (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.kambing.whole_price"
                                            type="number"
                                            min="100000"
                                            step="1"
                                            placeholder="mis. 3000000"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.kambing.whole_price']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.kambing.whole_price'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#B45309]">Min. DP / Ekor (Rp)</label>
                                        <input
                                            v-model.number="form.settings.qurban_prices.kambing.min_dp"
                                            type="number"
                                            min="0"
                                            step="1"
                                            placeholder="0 = bebas"
                                            class="min-h-9 w-full rounded-lg border border-[#FDE68A] bg-[#FFFBEB]/50 px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap['settings.qurban_prices.kambing.min_dp']" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap['settings.qurban_prices.kambing.min_dp'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Varian Tambahan Manual -->
                        <div class="space-y-2.5 border-t border-[#A7F3D0] pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-[#065F46] uppercase">Varian Tambahan Manual (Opsional)</p>
                                    <p class="text-[11px] text-[#57534E]">Contoh: Domba, Sapi Limosin. Maksimal 20 varian.</p>
                                </div>
                                <button
                                    type="button"
                                    :disabled="form.settings.qurban_custom_variants.length >= 20"
                                    class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-[#A7F3D0] bg-white px-2.5 text-xs font-bold text-[#065F46] hover:bg-[#ECFDF5] disabled:opacity-50"
                                    @click="addCustomVariant"
                                >
                                    <Plus class="h-3.5 w-3.5" /> Tambah Varian
                                </button>
                            </div>

                            <p v-if="errorsMap['settings.qurban_custom_variants']" class="text-[11px] text-[#B91C1C]">
                                {{ errorsMap['settings.qurban_custom_variants'] }}
                            </p>

                            <p v-if="form.settings.qurban_custom_variants.length === 0" class="text-xs text-[#78716C] italic">
                                Belum ada varian tambahan.
                            </p>

                            <div
                                v-for="(variant, idx) in form.settings.qurban_custom_variants"
                                :key="idx"
                                class="space-y-2 rounded-xl border border-[#E7E5E4] bg-white p-3"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="grid flex-1 gap-2 sm:grid-cols-[1.5fr_1fr_80px]">
                                        <div>
                                            <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Nama Varian *</label>
                                            <input
                                                v-model="variant.name"
                                                type="text"
                                                required
                                                maxlength="80"
                                                placeholder="mis. Domba Garut"
                                                class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs"
                                            />
                                            <p v-if="errorsMap[`settings.qurban_custom_variants.${idx}.name`]" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                                {{ errorsMap[`settings.qurban_custom_variants.${idx}.name`] }}
                                            </p>
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Jenis *</label>
                                            <select
                                                v-model="variant.animal_kind"
                                                class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2 text-xs"
                                                @change="onVariantKindChange(variant)"
                                            >
                                                <option value="sapi">Sapi</option>
                                                <option value="kambing">Kambing</option>
                                                <option value="domba">Domba</option>
                                            </select>
                                            <p v-if="errorsMap[`settings.qurban_custom_variants.${idx}.animal_kind`]" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                                {{ errorsMap[`settings.qurban_custom_variants.${idx}.animal_kind`] }}
                                            </p>
                                        </div>
                                        <div>
                                            <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Slot *</label>
                                            <input
                                                v-model.number="variant.max_shares"
                                                type="number"
                                                required
                                                min="1"
                                                max="20"
                                                step="1"
                                                :disabled="variant.animal_kind !== 'sapi'"
                                                class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2 text-xs tabular-nums disabled:cursor-not-allowed disabled:opacity-60"
                                            />
                                            <p v-if="errorsMap[`settings.qurban_custom_variants.${idx}.max_shares`]" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                                {{ errorsMap[`settings.qurban_custom_variants.${idx}.max_shares`] }}
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        class="mt-4 inline-flex min-h-9 items-center justify-center rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 text-[#B91C1C]"
                                        aria-label="Hapus varian"
                                        @click="removeCustomVariant(idx)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>

                                <div class="grid gap-2" :class="variant.max_shares > 1 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga 1 Ekor (Rp)</label>
                                        <input
                                            v-model.number="variant.whole_price"
                                            type="number"
                                            min="100000"
                                            step="1"
                                            placeholder="Opsional"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap[`settings.qurban_custom_variants.${idx}.whole_price`]" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap[`settings.qurban_custom_variants.${idx}.whole_price`] }}
                                        </p>
                                    </div>
                                    <div v-if="variant.max_shares > 1">
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#78716C]">Harga / Bagian (Rp)</label>
                                        <input
                                            v-model.number="variant.share_price"
                                            type="number"
                                            min="10000"
                                            step="1"
                                            placeholder="Opsional"
                                            class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap[`settings.qurban_custom_variants.${idx}.share_price`]" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap[`settings.qurban_custom_variants.${idx}.share_price`] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[10px] font-semibold text-[#B45309]">
                                            {{ variant.max_shares > 1 ? 'Min. DP / Bagian (Rp)' : 'Min. DP / Ekor (Rp)' }}
                                        </label>
                                        <input
                                            v-model.number="variant.min_dp"
                                            type="number"
                                            min="0"
                                            step="1"
                                            placeholder="0 = bebas"
                                            class="min-h-9 w-full rounded-lg border border-[#FDE68A] bg-[#FFFBEB]/50 px-2.5 text-xs tabular-nums"
                                        />
                                        <p v-if="errorsMap[`settings.qurban_custom_variants.${idx}.min_dp`]" class="mt-0.5 text-[10px] text-[#B91C1C]">
                                            {{ errorsMap[`settings.qurban_custom_variants.${idx}.min_dp`] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-[#1C1917]">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[#065F46]"
                            />
                            Aktifkan periode ini sekarang
                        </label>
                        <p v-if="form.errors.is_active" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.is_active }}</p>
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
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Periode' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>