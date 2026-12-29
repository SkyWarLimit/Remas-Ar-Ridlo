<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Compass,
    ExternalLink,
    Instagram,
    Mail,
    MapPin,
    MessageCircle,
    Target,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import BrandLogo from '@/components/remas/BrandLogo.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface Officer {
    role: string;
    name: string;
}

const props = defineProps<{
    about: {
        headline: string | null;
        history: string | null;
        vision: string | null;
        mission: string | null;
        officers: Officer[];
        maps_url: string | null;
        social_instagram: string | null;
        email: string | null;
    };
    orgProfile: {
        organization_name: string;
        mosque_name: string;
        address: string | null;
        whatsapp_committee: string | null;
    };
}>();

const page = usePage();
const branding = computed(() => (page.props.branding as Record<string, string | null> | undefined) ?? {});

const orgName = computed(() => props.orgProfile.organization_name || branding.value.organization_name || 'Remas Ar-Ridlo');
const mosqueName = computed(() => props.orgProfile.mosque_name || branding.value.mosque_name || 'Masjid Ar-Ridlo');

const missionItems = computed(() =>
    (props.about.mission ?? '')
        .split('\n')
        .map((line) => line.replace(/^[\-\•\*\d\.]+\s*/, '').trim())
        .filter((line) => line !== ''),
);

const safeMapsUrl = computed(() => {
    const raw = (props.about.maps_url ?? '').trim();
    if (!raw) return null;
    return /^https?:\/\//i.test(raw) ? raw : null;
});

const whatsappUrl = computed(() => {
    const digits = (props.orgProfile.whatsapp_committee ?? '').replace(/\D+/g, '');
    if (!digits) return null;
    const normalized = digits.startsWith('0')
        ? `62${digits.slice(1)}`
        : digits.startsWith('8')
          ? `62${digits}`
          : digits;
    const message = `Assalamu'alaikum ${orgName.value} / Panitia ${mosqueName.value}.`;
    return `https://wa.me/${normalized}?text=${encodeURIComponent(message)}`;
});

const instagramLink = computed(() => {
    const raw = (props.about.social_instagram ?? '').trim();
    if (!raw) return null;
    if (/^https?:\/\//i.test(raw)) return { label: raw.replace(/^https?:\/\/(www\.)?/i, ''), url: raw };
    const handle = raw.replace(/^@+/, '').replace(/[^a-zA-Z0-9._]/g, '');
    if (!handle) return null;
    return { label: `@${handle}`, url: `https://instagram.com/${handle}` };
});
</script>

<template>
    <PublicLayout>
        <Head :title="`Tentang — ${orgName}`" />

        <div class="space-y-8">
            <!-- Hero Card -->
            <section class="bg-hero-remas relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-sm sm:px-10 sm:py-12">
                <div class="hero-pattern-overlay pointer-events-none absolute inset-0" />
                <div class="relative z-10 flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div class="max-w-2xl space-y-3">
                        <div class="flex items-center gap-3">
                            <BrandLogo variant="remas" size="lg" rounded="2xl" />
                            <BrandLogo variant="mosque" size="lg" rounded="2xl" />
                        </div>
                        <p class="text-xs font-bold tracking-wider text-emerald-100 uppercase">
                            Profil {{ orgName }} • {{ mosqueName }}
                        </p>
                        <h1 class="text-2xl leading-tight font-extrabold tracking-tight sm:text-4xl">
                            {{ about.headline || `Tentang ${orgName}` }}
                        </h1>
                        <p v-if="orgProfile.address" class="flex items-start gap-2 text-sm text-emerald-50/90">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-[#F59E0B]" />
                            <span>{{ orgProfile.address }}</span>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <a
                            v-if="whatsappUrl"
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn-amber inline-flex min-h-11 items-center gap-2 rounded-xl px-5 text-sm font-bold shadow-sm"
                        >
                            <MessageCircle class="h-4 w-4" />
                            Hubungi Panitia
                        </a>
                        <a
                            v-if="safeMapsUrl"
                            :href="safeMapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/35 bg-white/10 px-5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/20"
                        >
                            <ExternalLink class="h-4 w-4" />
                            Buka Peta
                        </a>
                    </div>
                </div>
            </section>

            <!-- Sejarah / Deskripsi -->
            <section class="rounded-2xl border border-[#E7E5E4] bg-white p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-[#1C1917]">Profil &amp; Sejarah Singkat</h2>
                <p
                    v-if="about.history"
                    class="mt-3 max-w-4xl whitespace-pre-line text-sm leading-relaxed text-[#57534E] sm:text-base"
                >
                    {{ about.history }}
                </p>
                <p v-else class="mt-3 text-sm text-[#78716C]">
                    Informasi profil dan sejarah {{ orgName }} belum dilengkapi oleh admin.
                </p>
            </section>

            <!-- Visi & Misi -->
            <section v-if="about.vision || missionItems.length > 0" class="grid gap-5 md:grid-cols-2">
                <div class="rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-6">
                    <div class="mb-3 flex items-center gap-2 text-[#065F46]">
                        <Compass class="h-5 w-5" />
                        <h2 class="text-base font-extrabold">Visi</h2>
                    </div>
                    <p v-if="about.vision" class="whitespace-pre-line text-sm leading-relaxed text-[#065F46]">
                        {{ about.vision }}
                    </p>
                    <p v-else class="text-sm text-[#065F46]/70">Belum diisi.</p>
                </div>

                <div class="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-6">
                    <div class="mb-3 flex items-center gap-2 text-[#B45309]">
                        <Target class="h-5 w-5" />
                        <h2 class="text-base font-extrabold">Misi</h2>
                    </div>
                    <ul v-if="missionItems.length > 0" class="space-y-2 text-sm leading-relaxed text-[#B45309]">
                        <li v-for="(item, idx) in missionItems" :key="idx" class="flex items-start gap-2.5">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#D97706]" />
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#B45309]/70">Belum diisi.</p>
                </div>
            </section>

            <!-- Susunan Pengurus Inti -->
            <section v-if="about.officers.length > 0" class="rounded-2xl border border-[#E7E5E4] bg-white p-6 sm:p-8">
                <div class="mb-5 flex items-center gap-2">
                    <Users class="h-5 w-5 text-[#065F46]" />
                    <h2 class="text-lg font-extrabold text-[#1C1917]">Susunan Pengurus Inti</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="(officer, idx) in about.officers"
                        :key="idx"
                        class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                    >
                        <p class="text-[11px] font-bold tracking-wide text-[#065F46] uppercase">
                            {{ officer.role }}
                        </p>
                        <p class="mt-1 text-sm font-extrabold text-[#1C1917]">
                            {{ officer.name }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Kontak & Lokasi -->
            <section class="rounded-2xl border border-[#E7E5E4] bg-white p-6 sm:p-8">
                <h2 class="mb-4 text-lg font-extrabold text-[#1C1917]">Kontak &amp; Lokasi</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                        <p class="mb-1 flex items-center gap-1.5 text-xs font-bold text-[#57534E]">
                            <MapPin class="h-3.5 w-3.5 text-[#065F46]" /> Alamat
                        </p>
                        <p class="text-sm font-semibold text-[#1C1917]">
                            {{ orgProfile.address || mosqueName }}
                        </p>
                        <a
                            v-if="safeMapsUrl"
                            :href="safeMapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                        >
                            Lihat Google Maps <ExternalLink class="h-3 w-3" />
                        </a>
                    </div>

                    <div v-if="whatsappUrl" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                        <p class="mb-1 flex items-center gap-1.5 text-xs font-bold text-[#57534E]">
                            <MessageCircle class="h-3.5 w-3.5 text-[#065F46]" /> WhatsApp
                        </p>
                        <p class="text-sm font-semibold text-[#1C1917] tabular-nums">
                            {{ orgProfile.whatsapp_committee }}
                        </p>
                        <a
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                        >
                            Kirim Pesan <ExternalLink class="h-3 w-3" />
                        </a>
                    </div>

                    <div v-if="instagramLink" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                        <p class="mb-1 flex items-center gap-1.5 text-xs font-bold text-[#57534E]">
                            <Instagram class="h-3.5 w-3.5 text-[#065F46]" /> Instagram
                        </p>
                        <a
                            :href="instagramLink.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-sm font-semibold text-[#065F46] hover:underline"
                        >
                            {{ instagramLink.label }}
                        </a>
                    </div>

                    <div v-if="about.email" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                        <p class="mb-1 flex items-center gap-1.5 text-xs font-bold text-[#57534E]">
                            <Mail class="h-3.5 w-3.5 text-[#065F46]" /> Email
                        </p>
                        <a :href="`mailto:${about.email}`" class="break-all text-sm font-semibold text-[#065F46] hover:underline">
                            {{ about.email }}
                        </a>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap gap-2.5 border-t border-[#E7E5E4] pt-5">
                    <Link
                        href="/agenda-rutin"
                        class="btn-emerald inline-flex min-h-10 items-center rounded-xl px-4 text-xs font-bold"
                    >
                        Lihat Jadwal Rutin
                    </Link>
                    <Link
                        href="/kegiatan"
                        class="inline-flex min-h-10 items-center rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        Jelajahi Event Masjid
                    </Link>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>