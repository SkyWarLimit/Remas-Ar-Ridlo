<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Pencil,
    Power,
    UserPlus,
    Users,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDate, roleLabel } from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface StaffUser {
    id: number;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    created_at: string;
}

const props = defineProps<{
    users: {
        data: StaffUser[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    roles: Array<{ value: string; label: string }>;
    currentUserId: number;
}>();

const modalOpen = ref(false);
const editingUser = ref<StaffUser | null>(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'operator',
    is_active: true,
});

const openCreate = () => {
    editingUser.value = null;
    form.reset();
    form.role = 'operator';
    form.is_active = true;
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (user: StaffUser) => {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.role;
    form.is_active = user.is_active;
    form.clearErrors();
    modalOpen.value = true;
};

const submitForm = () => {
    if (!editingUser.value) {
        form.post('/admin/pengguna', {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.transform((data) => ({
            name: data.name,
            email: data.email,
            role: data.role,
            password: data.password || null,
        })).put(`/admin/pengguna/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const toggleActive = (user: StaffUser) => {
    router.post(`/admin/pengguna/${user.id}/toggle-active`, {}, { preserveScroll: true });
};

const roleBadgeClass = (role: string) => {
    if (role === 'system_admin') return 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]';
    if (role === 'operator') return 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]';
    return 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]';
};

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <StaffLayout title="Akun Pengurus">
        <Head title="Akun Pengurus — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Akun Pengurus</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        Tidak ada hapus permanen akun agar histori audit tetap utuh — cukup nonaktifkan bila tidak menjabat.
                    </p>
                </div>
                <button
                    type="button"
                    class="btn-emerald inline-flex min-h-11 w-fit items-center gap-2 rounded-xl px-4 text-sm font-bold shadow-sm"
                    @click="openCreate"
                >
                    <UserPlus class="h-4 w-4" />
                    Tambah Akun
                </button>
            </div>

            <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div v-if="users.data.length === 0" class="px-6 py-12 text-center">
                    <Users class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada akun staf.</p>
                </div>

                <template v-else>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] text-left text-sm">
                            <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                                <tr>
                                    <th class="px-5 py-3">Nama &amp; Email</th>
                                    <th class="px-5 py-3">Role</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3">Terdaftar</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                <tr v-for="u in users.data" :key="u.id" class="hover:bg-[#FAFAF9]/70">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-[#1C1917]">
                                            {{ u.name }}
                                            <span
                                                v-if="u.id === currentUserId"
                                                class="ml-1 rounded bg-[#ECFDF5] px-1.5 py-0.5 text-[10px] font-bold text-[#065F46]"
                                            >
                                                Anda
                                            </span>
                                        </p>
                                        <p class="text-xs text-[#57534E]">{{ u.email }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                            :class="roleBadgeClass(u.role)"
                                        >
                                            {{ roleLabel(u.role) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                            :class="
                                                u.is_active
                                                    ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                                    : 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'
                                            "
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="u.is_active ? 'bg-[#059669]' : 'bg-[#DC2626]'"
                                            />
                                            {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-[#57534E] tabular-nums">
                                        {{ formatDate(u.created_at) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                                                @click="openEdit(u)"
                                            >
                                                <Pencil class="h-3.5 w-3.5" /> Edit
                                            </button>
                                            <button
                                                v-if="u.id !== currentUserId"
                                                type="button"
                                                class="inline-flex min-h-9 items-center gap-1 rounded-lg border px-3 text-xs font-bold"
                                                :class="
                                                    u.is_active
                                                        ? 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'
                                                        : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                                "
                                                @click="toggleActive(u)"
                                            >
                                                <Power class="h-3.5 w-3.5" />
                                                {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="users.links.length > 3"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] bg-[#FAFAF9] px-5 py-3 text-xs"
                    >
                        <p class="text-[#57534E] tabular-nums">
                            Menampilkan {{ users.from ?? 0 }}–{{ users.to ?? 0 }} dari {{ users.total }} akun
                        </p>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, i) in users.links" :key="i">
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
                </template>
            </div>
        </div>

        <!-- Modal Create/Edit -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="modalOpen = false" />
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">
                        {{ editingUser ? 'Edit Akun Pengurus' : 'Tambah Akun Pengurus' }}
                    </h3>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]"
                        @click="modalOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitForm">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Lengkap *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Email *</label>
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Role *</label>
                        <select
                            v-model="form.role"
                            :disabled="editingUser?.id === currentUserId"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm disabled:opacity-60 focus:border-[#065F46] focus:outline-none"
                        >
                            <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                        <p v-if="editingUser?.id === currentUserId" class="mt-1 text-[11px] text-[#78716C]">
                            Role akun sendiri tidak dapat diturunkan.
                        </p>
                        <p v-if="form.errors.role" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.role }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                            {{ editingUser ? 'Password Baru (kosongkan jika tidak diganti)' : 'Password (min. 8 karakter) *' }}
                        </label>
                        <input
                            v-model="form.password"
                            type="password"
                            :required="!editingUser"
                            minlength="8"
                            autocomplete="new-password"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3.5 text-sm focus:border-[#065F46] focus:outline-none"
                        />
                        <p v-if="form.errors.password" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.password }}</p>
                    </div>

                    <label
                        v-if="!editingUser"
                        class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-[#1C1917]"
                    >
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded accent-[#065F46]" />
                        Langsung aktifkan akun
                    </label>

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
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Akun' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>