<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { History, RotateCcw } from 'lucide-vue-next';
import { ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime, roleLabel } from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface LogItem {
    id: number;
    user_id: number | null;
    action: string;
    model_type: string | null;
    model_id: number | null;
    old_values: Record<string, any> | null;
    new_values: Record<string, any> | null;
    created_at: string;
    user: { id: number; name: string; email: string; role: string } | null;
}

const props = defineProps<{
    logs: {
        data: LogItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    users: Array<{ id: number; name: string }>;
    availableActions: string[];
    filters: {
        action: string;
        user_id: number | null;
        date_from: string;
        date_to: string;
    };
}>();

const filterAction = ref(props.filters.action || '');
const filterUserId = ref(props.filters.user_id ? String(props.filters.user_id) : '');
const filterDateFrom = ref(props.filters.date_from || '');
const filterDateTo = ref(props.filters.date_to || '');

const applyFilters = () => {
    router.get(
        '/admin/log-audit',
        {
            action: filterAction.value || undefined,
            user_id: filterUserId.value || undefined,
            date_from: filterDateFrom.value || undefined,
            date_to: filterDateTo.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    filterAction.value = '';
    filterUserId.value = '';
    filterDateFrom.value = '';
    filterDateTo.value = '';
    router.get('/admin/log-audit', {}, { preserveState: true, preserveScroll: true, replace: true });
};

const shortModelName = (type: string | null) => {
    if (!type) return '-';
    const parts = type.split('\\');
    return parts[parts.length - 1];
};

const formatJson = (obj: Record<string, any> | null) => {
    if (!obj || Object.keys(obj).length === 0) return null;
    return JSON.stringify(obj, null, 2);
};

const actionBadgeClass = (action: string) => {
    if (action.includes('deleted') || action.includes('rejected')) {
        return 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]';
    }
    if (action.includes('created') || action.includes('verified') || action.includes('restored') || action.includes('activated')) {
        return 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]';
    }
    return 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]';
};

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <StaffLayout title="Log Audit">
        <Head title="Log Audit — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Log Audit Sistem</h2>
                    <span class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2.5 py-0.5 text-xs font-semibold text-[#57534E]">
                        Append-Only • Read-Only
                    </span>
                </div>
                <p class="mt-0.5 text-sm text-[#57534E]">
                    Rekam jejak seluruh perubahan data, verifikasi, penghapusan, dan pengaturan.
                </p>
            </div>

            <!-- Filters -->
            <form
                class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-12"
                @submit.prevent="applyFilters"
            >
                <select
                    v-model="filterAction"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-3 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Aksi</option>
                    <option v-for="a in availableActions" :key="a" :value="a">{{ a }}</option>
                </select>
                <select
                    v-model="filterUserId"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-3 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Pelaku</option>
                    <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.name }}</option>
                </select>
                <input
                    v-model="filterDateFrom"
                    type="date"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                    title="Dari tanggal"
                />
                <input
                    v-model="filterDateTo"
                    type="date"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-2 focus:border-[#065F46] focus:outline-none"
                    title="Sampai tanggal"
                />
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="btn-emerald min-h-10 flex-1 rounded-xl px-3 text-xs font-bold">
                        Filter
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E7E5E4] px-3 text-[#57534E] hover:bg-[#F5F5F4]"
                        @click="resetFilters"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </button>
                </div>
            </form>

            <!-- Logs List -->
            <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div v-if="logs.data.length === 0" class="px-6 py-12 text-center">
                    <History class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada catatan audit pada filter ini.</p>
                </div>

                <div v-else class="divide-y divide-[#E7E5E4]">
                    <div v-for="log in logs.data" :key="log.id" class="space-y-2.5 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                    :class="actionBadgeClass(log.action)"
                                >
                                    {{ log.action }}
                                </span>
                                <span class="text-xs font-semibold text-[#57534E] tabular-nums">
                                    {{ shortModelName(log.model_type) }}<template v-if="log.model_id"> #{{ log.model_id }}</template>
                                </span>
                            </div>
                            <span class="text-xs font-medium text-[#78716C] tabular-nums">
                                {{ formatDateTime(log.created_at) }}
                            </span>
                        </div>

                        <p class="text-xs text-[#57534E]">
                            Pelaku:
                            <strong class="text-[#1C1917]">{{ log.user?.name ?? 'Sistem / Publik' }}</strong>
                            <template v-if="log.user"> ({{ roleLabel(log.user.role) }})</template>
                        </p>

                        <details
                            v-if="formatJson(log.old_values) || formatJson(log.new_values)"
                            class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-xs"
                        >
                            <summary class="cursor-pointer font-semibold text-[#065F46]">
                                Lihat detail perubahan (sebelum → sesudah)
                            </summary>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <p class="mb-1 text-[11px] font-bold text-[#78716C] uppercase">Sebelum</p>
                                    <pre class="overflow-x-auto rounded-lg border border-[#E7E5E4] bg-white p-2.5 font-mono text-[11px] text-[#44403C]">{{ formatJson(log.old_values) ?? '(kosong)' }}</pre>
                                </div>
                                <div>
                                    <p class="mb-1 text-[11px] font-bold text-[#065F46] uppercase">Sesudah</p>
                                    <pre class="overflow-x-auto rounded-lg border border-[#A7F3D0] bg-[#ECFDF5]/40 p-2.5 font-mono text-[11px] text-[#1C1917]">{{ formatJson(log.new_values) ?? '(kosong)' }}</pre>
                                </div>
                            </div>
                        </details>
                    </div>
                </div>

                <div
                    v-if="logs.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] bg-[#FAFAF9] px-5 py-3 text-xs"
                >
                    <p class="text-[#57534E] tabular-nums">
                        Menampilkan {{ logs.from ?? 0 }}–{{ logs.to ?? 0 }} dari {{ logs.total }} log
                    </p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, i) in logs.links" :key="i">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg border px-2.5 py-1 font-semibold"
                                :class="
                                    link.active
                                        ? 'border-[#065F46] bg-[#065F46] text-white'
                                        : 'border-[#E7E5E4] bg-white text-[#57534E]'
                                "
                            >
                                {{ cleanPageLabel(link.label) }}
                            </Link>
                            <span v-else class="rounded-lg border border-[#E7E5E4] px-2.5 py-1 text-[#A8A29E]">
                                {{ cleanPageLabel(link.label) }}
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>