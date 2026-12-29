<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Check, Printer, Share2 } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import { formatDateTime, formatKg, formatRupiah } from '@/lib/format';

interface ReceiptItem {
    category: string;
    category_label: string;
    payment_medium: 'beras' | 'uang';
    qty: number | null;
    rice_kg: number | null;
    cash_amount: number | null;
}

const props = defineProps<{
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        address?: string;
    };
    receipt: {
        receipt_code: string | null;
        ledger_ref: string | null;
        muzakki_name: string;
        show_on_board: boolean;
        status: string;
        status_label: string;
        verified_at: string | null;
        period_name: string | null;
        items: ReceiptItem[];
    };
}>();

const page = usePage();
const branding = computed(() => (page.props.branding as Record<string, string | null> | undefined) ?? {});

const currentUrl = ref('');

onMounted(() => {
    currentUrl.value = window.location.href;
});

const totalRiceKg = computed(() =>
    props.receipt.items
        .filter((item) => item.payment_medium === 'beras')
        .reduce((sum, item) => sum + Number(item.rice_kg ?? 0), 0),
);

const totalCashAmount = computed(() =>
    props.receipt.items
        .filter((item) => item.payment_medium === 'uang')
        .reduce((sum, item) => sum + Number(item.cash_amount ?? 0), 0),
);

const waShareUrl = computed(() => {
    const parts: string[] = [];
    if (totalRiceKg.value > 0) parts.push(`${formatKg(totalRiceKg.value)} beras`);
    if (totalCashAmount.value > 0) parts.push(formatRupiah(totalCashAmount.value));
    const message = [
        `Bukti Terima Zakat — ${props.orgProfile.mosque_name || 'Masjid Ar-Ridlo'}`,
        `No. Kuitansi: ${props.receipt.receipt_code ?? '-'}`,
        `Muzakki: ${props.receipt.muzakki_name}`,
        `Total: ${parts.join(' + ') || '-'}`,
        currentUrl.value ? `Tautan resmi: ${currentUrl.value}` : '',
    ]
        .filter(Boolean)
        .join('\n');

    return `https://wa.me/?text=${encodeURIComponent(message)}`;
});

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <div class="bg-canvas-remas flex min-h-screen flex-col items-center px-4 py-6 sm:py-10">
        <Head :title="`Kuitansi ${receipt.receipt_code ?? ''} — Remas Ar-Ridlo`" />

        <div class="no-print mb-5 flex w-full max-w-[560px] items-center justify-between">
            <Link
                href="/"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
            >
                <ArrowLeft class="h-4 w-4" />
                Beranda
            </Link>
            <p class="text-sm font-bold text-[#1C1917]">Bukti Terima Zakat</p>
            <span class="w-16" />
        </div>

        <article class="w-full max-w-[560px] overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm">
            <div class="bg-accent-strip h-2 w-full" />

            <!-- Header Section -->
            <div class="px-6 pt-7 pb-6 text-center sm:px-8">
                <div class="mb-3 flex items-center justify-center gap-3">
                    <BrandLogo v-if="branding.mosque_logo_url" variant="mosque" size="lg" />
                    <BrandLogo v-if="branding.logo_url" variant="remas" size="lg" />
                    <div
                        v-if="!branding.logo_url && !branding.mosque_logo_url"
                        class="flex h-12 w-12 items-center justify-center rounded-full bg-[#ECFDF5] text-[#059669] ring-4 ring-[#ECFDF5]/60"
                    >
                        <Check class="h-6 w-6 stroke-[2.75]" />
                    </div>
                </div>
                <p class="text-xs font-extrabold tracking-widest text-[#065F46] uppercase">
                    {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }} • {{ orgProfile.organization_name || 'Remas Ar-Ridlo' }}
                </p>
                <div class="mt-3 flex justify-center">
                    <StatusBadge :value="receipt.status" :label="receipt.status_label" />
                </div>
                <p class="mt-3 text-2xl font-extrabold tracking-wide text-[#1C1917] tabular-nums sm:text-3xl">
                    {{ receipt.receipt_code ?? '-' }}
                </p>
                <p v-if="receipt.ledger_ref" class="mt-1 text-xs font-medium text-[#78716C]">
                    Ref. Buku Besar: {{ receipt.ledger_ref }}
                </p>
            </div>

            <!-- Perforated Dashed Divider -->
            <div class="relative flex items-center">
                <span class="-ml-2.5 h-5 w-5 rounded-full border-r border-[#E7E5E4] bg-[#FAFAF9]" />
                <div class="flex-1 border-t border-dashed border-[#D6D3D1]" />
                <span class="-mr-2.5 h-5 w-5 rounded-full border-l border-[#E7E5E4] bg-[#FAFAF9]" />
            </div>

            <!-- Metadata & Items -->
            <div class="space-y-5 px-6 py-6 sm:px-8">
                <dl class="space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[#57534E]">Muzakki</dt>
                        <dd class="text-right font-bold text-[#1C1917]">{{ receipt.muzakki_name }}</dd>
                    </div>
                    <div v-if="receipt.period_name" class="flex items-start justify-between gap-4">
                        <dt class="text-[#57534E]">Periode</dt>
                        <dd class="text-right font-semibold text-[#1C1917]">{{ receipt.period_name }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[#57534E]">Tanggal Verifikasi</dt>
                        <dd class="text-right font-semibold text-[#1C1917] tabular-nums">
                            {{ formatDateTime(receipt.verified_at) }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[#57534E]">Tampil di Papan Live</dt>
                        <dd class="text-right font-semibold text-[#1C1917]">
                            {{ receipt.show_on_board ? 'Ya (Nama Asli)' : 'Disamarkan (Hamba Allah)' }}
                        </dd>
                    </div>
                </dl>

                <div class="border-t border-[#E7E5E4] pt-4">
                    <p class="mb-2.5 text-xs font-bold tracking-wide text-[#57534E] uppercase">Rincian Setoran</p>
                    <div class="divide-y divide-[#E7E5E4] rounded-xl border border-[#E7E5E4] bg-[#FAFAF9]">
                        <div
                            v-for="(item, index) in receipt.items"
                            :key="index"
                            class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                        >
                            <div>
                                <p class="font-bold text-[#1C1917]">{{ item.category_label }}</p>
                                <p v-if="item.qty" class="text-xs text-[#78716C] tabular-nums">
                                    {{ item.qty }} {{ item.category === 'fidyah' ? 'hari' : 'jiwa' }}
                                </p>
                            </div>
                            <span
                                class="rounded-full border px-2.5 py-0.5 text-xs font-bold tabular-nums"
                                :class="
                                    item.payment_medium === 'beras'
                                        ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                        : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                "
                            >
                                {{ item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Strictly Separated Totals -->
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="card-rice rounded-xl px-4 py-3">
                        <p class="text-[11px] font-bold text-[#B45309] uppercase">Total Beras</p>
                        <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">{{ formatKg(totalRiceKg) }}</p>
                    </div>
                    <div class="card-cash rounded-xl px-4 py-3">
                        <p class="text-[11px] font-bold text-[#065F46] uppercase">Total Uang</p>
                        <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">{{ formatRupiah(totalCashAmount) }}</p>
                    </div>
                </div>

                <p class="pt-1 text-center text-xs leading-relaxed text-[#57534E]">
                    Jazakumullahu khairan katsiran. Semoga zakat dan donasi Anda menjadi berkah serta diterima Allah SWT.
                </p>
            </div>
        </article>

        <!-- Actions -->
        <div class="no-print mt-5 grid w-full max-w-[560px] gap-3 sm:grid-cols-2">
            <a
                :href="waShareUrl"
                target="_blank"
                rel="noopener"
                class="btn-emerald inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold shadow-sm transition"
            >
                <Share2 class="h-4 w-4" />
                Bagikan via WhatsApp
            </a>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 py-2.5 text-sm font-semibold text-[#1C1917] transition hover:bg-[#F5F5F4]"
                @click="printReceipt"
            >
                <Printer class="h-4 w-4" />
                Simpan / Cetak PDF
            </button>
        </div>
    </div>
</template>