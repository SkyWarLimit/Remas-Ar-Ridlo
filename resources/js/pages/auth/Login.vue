<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    Eye,
    EyeOff,
    Loader2,
    Lock,
    LogIn,
    Mail,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword?: boolean;
    canRegister?: boolean;
}>();

const page = usePage();
const showPassword = ref(false);

const orgName = computed(
    () =>
        (page.props.branding as { organization_name?: string } | undefined)?.organization_name ||
        'Remas Ar-Ridlo',
);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const errorSummary = computed(() => {
    const emailErr = form.errors.email;
    const passwordErr = form.errors.password;

    if (emailErr && passwordErr) {
        return 'Alamat email dan password belum sesuai. Silakan periksa kembali.';
    }

    return emailErr || passwordErr || null;
});

const validateBeforeSubmit = (): boolean => {
    form.clearErrors();

    const trimmedEmail = form.email.trim();
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    let valid = true;

    if (!trimmedEmail) {
        form.setError('email', 'Alamat email wajib diisi.');
        valid = false;
    } else if (!emailPattern.test(trimmedEmail)) {
        form.setError('email', 'Format alamat email tidak valid.');
        valid = false;
    }

    if (!form.password) {
        form.setError('password', 'Password wajib diisi.');
        valid = false;
    }

    return valid;
};

const submit = () => {
    if (!validateBeforeSubmit()) {
        return;
    }

    form.email = form.email.trim();

    form.post('/login', {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <Head :title="`Masuk Pengurus — ${orgName}`" />

    <div>
        <div class="mb-6 border-t border-[#E7E5E4] pt-5 text-center">
            <h1 class="text-xl font-extrabold tracking-tight text-[#1C1917]">
                Masuk Panel Pengurus
            </h1>
            <p class="mt-1 text-sm text-[#57534E]">
                Gunakan akun email dan password pengurus Anda untuk melanjutkan.
            </p>
        </div>

        <!-- Status alert (misal setelah reset password) -->
        <div
            v-if="status"
            class="mb-4 flex items-start gap-2.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-sm font-medium text-[#065F46]"
            role="status"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ status }}</span>
        </div>

        <!-- Ringkasan error login -->
        <div
            v-if="errorSummary"
            class="mb-4 flex items-start gap-2.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-sm font-medium text-[#B91C1C]"
            role="alert"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ errorSummary }}</span>
        </div>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <!-- Email -->
            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-[#1C1917]">
                    Alamat Email
                </label>
                <div class="relative">
                    <Mail
                        class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#78716C]"
                    />
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        name="email"
                        autofocus
                        autocomplete="email"
                        placeholder="pengurus@arridlo.id"
                        class="min-h-11 w-full rounded-xl border bg-[#FAFAF9] py-2.5 pr-4 pl-10 text-sm text-[#1C1917] placeholder:text-[#78716C] transition focus:border-[#059669] focus:bg-white focus:ring-2 focus:ring-[#059669]/20 focus:outline-none"
                        :class="form.errors.email ? 'border-[#FECACA]' : 'border-[#E7E5E4]'"
                        @input="form.clearErrors('email')"
                    />
                </div>
                <p
                    v-if="form.errors.email"
                    class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-[#B91C1C]"
                >
                    <AlertCircle class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span>{{ form.errors.email }}</span>
                </p>
            </div>

            <!-- Password -->
            <div>
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="password" class="block text-sm font-semibold text-[#1C1917]">
                        Password
                    </label>
                    <Link
                        v-if="canResetPassword"
                        href="/forgot-password"
                        class="text-xs font-semibold text-[#065F46] hover:underline"
                    >
                        Lupa password?
                    </Link>
                </div>
                <div class="relative">
                    <Lock
                        class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#78716C]"
                    />
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        class="min-h-11 w-full rounded-xl border bg-[#FAFAF9] py-2.5 pr-11 pl-10 text-sm text-[#1C1917] placeholder:text-[#78716C] transition focus:border-[#059669] focus:bg-white focus:ring-2 focus:ring-[#059669]/20 focus:outline-none"
                        :class="form.errors.password ? 'border-[#FECACA]' : 'border-[#E7E5E4]'"
                        @input="form.clearErrors('password')"
                    />
                    <button
                        type="button"
                        class="absolute top-1/2 right-2.5 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-[#78716C] transition hover:bg-[#F5F5F4] hover:text-[#1C1917]"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        @click="showPassword = !showPassword"
                    >
                        <EyeOff v-if="showPassword" class="h-4 w-4" />
                        <Eye v-else class="h-4 w-4" />
                    </button>
                </div>
                <p
                    v-if="form.errors.password"
                    class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-[#B91C1C]"
                >
                    <AlertCircle class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span>{{ form.errors.password }}</span>
                </p>
            </div>

            <!-- Remember me -->
            <div class="flex items-center justify-between pt-0.5">
                <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-[#57534E] select-none">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        name="remember"
                        class="h-4 w-4 rounded border-[#E7E5E4] accent-[#065F46]"
                    />
                    <span>Ingat saya di perangkat ini</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button
                type="submit"
                :disabled="form.processing"
                class="btn-emerald mt-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold shadow-sm transition disabled:cursor-not-allowed disabled:opacity-70"
            >
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <LogIn v-else class="h-4 w-4" />
                <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Dashboard' }}</span>
            </button>
        </form>

        <p class="mt-5 rounded-xl bg-[#FAFAF9] px-3.5 py-2.5 text-center text-xs leading-relaxed text-[#57534E]">
            Belum punya akun atau lupa akses? Hubungi <strong class="font-semibold text-[#1C1917]">System Admin</strong> untuk aktivasi akun pengurus.
        </p>
    </div>
</template>