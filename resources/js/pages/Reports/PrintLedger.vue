<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';
import { computed } from 'vue';
import { formatDateTime, formatKg, formatRupiah } from '@/lib/format';

interface LedgerRow {
    id: number;
    ledger_ref: string | null;
    receipt_code: string | null;
    muzakki_name: string;
    rt_rw: string | null;
    status: string;
    status_label: string;
    verified_at: string | null;
    verified_by_name: string | null;
    fitrah_jiwa: number;
    fitrah_rice_kg: number;
    fitrah_cash: number;
    mal_rice_kg: number;
    mal_cash: number;
    fidyah_hari: number;
    fidyah_rice_kg: number;
    fidyah_cash: number;
    infaq_rice_kg: number;
    infaq_cash: number;
    sedekah_rice_kg: number;
    sedekah_cash: number;
    total_rice_kg: number;
    total_cash_amount: number;
}

const props = defineProps<{
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        address?: string;
    };
    selectedPeriod: { id: number; name: string } | null;
    officialSummary: {
        total_transactions: number;
        total_fitrah_jiwa: number;
        total_rice_kg: number;
        total_cash_amount: number;
    } | null;
    rows: LedgerRow[];
    printedAt: string;
}>();

const totals = computed(() =>
    props.rows.reduce(
        (acc, r) => {
            acc.fitrah_jiwa += r.fitrah_jiwa;
            acc.fitrah_rice_kg += r.fitrah_rice_kg;
            acc.fitrah_cash += r.fitrah_cash;
            acc.mal_rice_kg += r.mal_rice_kg;
            acc.mal_cash += r.mal_cash;
            acc.fidyah_hari += r.fidyah_hari;
            acc.fidyah_rice_kg += r.fidyah_rice_kg;
            acc.fidyah_cash += r.fidyah_cash;
            acc.infaq_rice_kg += r.infaq_rice_kg;
            acc.infaq_cash += r.infaq_cash;
            acc.sedekah_rice_kg += r.sedekah_rice_kg;
            acc.sedekah_cash += r.sedekah_cash;
            acc.total_rice_kg += r.total_rice_kg;
            acc.total_cash_amount += r.total_cash_amount;
            return acc;
        },
        {
            fitrah_jiwa: 0,
            fitrah_rice_kg: 0,
            fitrah_cash: 0,
            mal_rice_kg: 0,
            mal_cash: 0,
            fidyah_hari: 0,
            fidyah_rice_kg: 0,
            fidyah_cash: 0,
            infaq_rice_kg: 0,
            infaq_cash: 0,
            sedekah_rice_kg: 0,
            sedekah_cash: 0,
            total_rice_kg: 0,
            total_cash_amount: 0,
        },
    ),
);

const numOrEmpty = (val: number) => (val > 0 ? val : '');
const printLedger = () => window.print();
</script>

<template>
    <div class="min-h-screen bg-[#FAFAF9] p-4 text-[#1C1917] sm:p-6 print:bg-white print:p-0">
        <Head :title="`Cetak Buku Besar — ${selectedPeriod?.name ?? 'Remas Ar-Ridlo'}`" />

        <!-- Print Toolbar -->
        <div class="no-print mx-auto mb-5 flex max-w-[1280px] flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3 shadow-sm">
            <Link
                :href="selectedPeriod ? `/laporan?period_id=${selectedPeriod.id}` : '/laporan'"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
            >
                <ArrowLeft class="h-4 w-4" />
                Kembali ke Laporan
            </Link>
            <div class="flex items-center gap-3">
                <p class="hidden text-xs text-[#57534E] sm:block">
                    Gunakan orientasi <strong>Landscape (A4)</strong> saat menyimpan PDF.
                </p>
                <button
                    type="button"
                    class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold"
                    @click="printLedger"
                >
                    <Printer class="h-4 w-4" />
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- Printable Sheet -->
        <div class="mx-auto max-w-[1280px] rounded-2xl border border-[#E7E5E4] bg-white p-6 shadow-sm print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">
            <header class="mb-5 border-b-2 border-[#1C1917] pb-4 text-center">
                <p class="text-xs font-extrabold tracking-widest text-[#065F46] uppercase">
                    {{ orgProfile.organization_name || 'Remas Ar-Ridlo' }} • {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }}
                </p>
                <h1 class="mt-1 text-xl font-extrabold uppercase">
                    Buku Besar Penerimaan Zakat, Fidyah, Infaq &amp; Sedekah
                </h1>
                <p class="mt-0.5 text-xs text-[#57534E]">
                    Periode: <strong>{{ selectedPeriod?.name ?? '-' }}</strong>
                    <template v-if="orgProfile.address"> • {{ orgProfile.address }}</template>
                </p>
                <p class="mt-1 text-[11px] text-[#78716C] tabular-nums">
                    Dicetak pada: {{ formatDateTime(printedAt) }} • Khusus transaksi Terverifikasi ({{ rows.length }} transaksi)
                </p>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-[#1C1917] text-[10px] tabular-nums">
                    <thead>
                        <tr class="bg-[#ECFDF5] font-bold">
                            <th rowspan="2" class="border border-[#1C1917] px-1.5 py-1.5">No</th>
                            <th rowspan="2" class="border border-[#1C1917] px-1.5 py-1.5">Ref. Buku / Kuitansi</th>
                            <th rowspan="2" class="border border-[#1C1917] px-1.5 py-1.5 text-left">Muzakki / RT-RW</th>
                            <th colspan="3" class="border border-[#1C1917] px-1.5 py-1">Zakat Fitrah</th>
                            <th colspan="2" class="border border-[#1C1917] px-1.5 py-1">Zakat Mal</th>
                            <th colspan="3" class="border border-[#1C1917] px-1.5 py-1">Fidyah</th>
                            <th colspan="2" class="border border-[#1C1917] px-1.5 py-1">Infaq</th>
                            <th colspan="2" class="border border-[#1C1917] px-1.5 py-1">Sedekah</th>
                            <th rowspan="2" class="border border-[#1C1917] px-1.5 py-1.5 text-right">Total Beras (kg)</th>
                            <th rowspan="2" class="border border-[#1C1917] px-1.5 py-1.5 text-right">Total Uang (Rp)</th>
                        </tr>
                        <tr class="bg-[#FAFAF9] font-semibold">
                            <th class="border border-[#1C1917] px-1 py-1">Jiwa</th>
                            <th class="border border-[#1C1917] px-1 py-1">Beras</th>
                            <th class="border border-[#1C1917] px-1 py-1">Uang</th>
                            <th class="border border-[#1C1917] px-1 py-1">Beras</th>
                            <th class="border border-[#1C1917] px-1 py-1">Uang</th>
                            <th class="border border-[#1C1917] px-1 py-1">Hari</th>
                            <th class="border border-[#1C1917] px-1 py-1">Beras</th>
                            <th class="border border-[#1C1917] px-1 py-1">Uang</th>
                            <th class="border border-[#1C1917] px-1 py-1">Beras</th>
                            <th class="border border-[#1C1917] px-1 py-1">Uang</th>
                            <th class="border border-[#1C1917] px-1 py-1">Beras</th>
                            <th class="border border-[#1C1917] px-1 py-1">Uang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="rows.length === 0">
                            <td colspan="17" class="border border-[#1C1917] px-3 py-6 text-center text-[#57534E]">
                                Belum ada transaksi terverifikasi pada periode ini.
                            </td>
                        </tr>
                        <tr v-for="(r, idx) in rows" :key="r.id">
                            <td class="border border-[#1C1917] px-1 py-1 text-center">{{ idx + 1 }}</td>
                            <td class="border border-[#1C1917] px-1.5 py-1 whitespace-nowrap">
                                <div class="font-bold">{{ r.receipt_code ?? '-' }}</div>
                                <div v-if="r.ledger_ref" class="text-[9px] text-[#57534E]">{{ r.ledger_ref }}</div>
                            </td>
                            <td class="border border-[#1C1917] px-1.5 py-1">
                                <span class="font-semibold">{{ r.muzakki_name }}</span>
                                <span v-if="r.rt_rw" class="text-[9px] text-[#57534E]"> ({{ r.rt_rw }})</span>
                            </td>
                            <td class="border border-[#1C1917] px-1 py-1 text-center">{{ numOrEmpty(r.fitrah_jiwa) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.fitrah_rice_kg ? r.fitrah_rice_kg.toFixed(2) : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.fitrah_cash ? r.fitrah_cash.toLocaleString('id-ID') : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.mal_rice_kg ? r.mal_rice_kg.toFixed(2) : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.mal_cash ? r.mal_cash.toLocaleString('id-ID') : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-center">{{ numOrEmpty(r.fidyah_hari) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.fidyah_rice_kg ? r.fidyah_rice_kg.toFixed(2) : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.fidyah_cash ? r.fidyah_cash.toLocaleString('id-ID') : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.infaq_rice_kg ? r.infaq_rice_kg.toFixed(2) : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.infaq_cash ? r.infaq_cash.toLocaleString('id-ID') : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.sedekah_rice_kg ? r.sedekah_rice_kg.toFixed(2) : '' }}</td>
                            <td class="border border-[#1C1917] px-1 py-1 text-right">{{ r.sedekah_cash ? r.sedekah_cash.toLocaleString('id-ID') : '' }}</td>
                            <td class="border border-[#1C1917] px-1.5 py-1 text-right font-bold">{{ r.total_rice_kg ? formatKg(r.total_rice_kg) : '' }}</td>
                            <td class="border border-[#1C1917] px-1.5 py-1 text-right font-bold">{{ r.total_cash_amount ? formatRupiah(r.total_cash_amount) : '' }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#FFFBEB] font-extrabold">
                            <td colspan="3" class="border border-[#1C1917] px-2 py-1.5 text-right uppercase">
                                Jumlah Keseluruhan
                            </td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-center">{{ totals.fitrah_jiwa }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.fitrah_rice_kg.toFixed(2) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.fitrah_cash.toLocaleString('id-ID') }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.mal_rice_kg.toFixed(2) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.mal_cash.toLocaleString('id-ID') }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-center">{{ totals.fidyah_hari }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.fidyah_rice_kg.toFixed(2) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.fidyah_cash.toLocaleString('id-ID') }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.infaq_rice_kg.toFixed(2) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.infaq_cash.toLocaleString('id-ID') }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.sedekah_rice_kg.toFixed(2) }}</td>
                            <td class="border border-[#1C1917] px-1 py-1.5 text-right">{{ totals.sedekah_cash.toLocaleString('id-ID') }}</td>
                            <td class="border border-[#1C1917] px-1.5 py-1.5 text-right text-[#B45309]">{{ formatKg(totals.total_rice_kg) }}</td>
                            <td class="border border-[#1C1917] px-1.5 py-1.5 text-right text-[#065F46]">{{ formatRupiah(totals.total_cash_amount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Signature Block -->
            <div class="mt-8 grid grid-cols-2 gap-8 text-center text-xs sm:grid-cols-3">
                <div>
                    <p class="mb-14">Mengetahui,<br /><strong>Ketua Takmir Masjid Ar-Ridlo</strong></p>
                    <p class="font-bold">( ___________________________ )</p>
                </div>
                <div class="hidden sm:block" />
                <div>
                    <p class="mb-14">Penanggung Jawab,<br /><strong>Ketua Panitia Remas Ar-Ridlo</strong></p>
                    <p class="font-bold">( ___________________________ )</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm;
    }
}
</style>