<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Building2,
    CheckCircle2,
    ExternalLink,
    Instagram,
    Mail,
    MapPin,
    Phone,
    Target,
    UserRound,
    Users,
} from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';
import { handleSpotlightMove, useScrollReveal } from '@/composables/useSpotlightAndReveal';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface OfficerItem {
    role: string;
    name: string;
    photo_url?: string | null;
}

interface AboutSection {
    headline: string | null;
    history: string | null;
    vision: string | null;
    mission: string | null;
    officers: OfficerItem[];
    maps_url: string | null;
    social_instagram: string | null;
    email: string | null;
}

const props = defineProps<{
    about: AboutSection;
    mosqueAbout: AboutSection;
    orgProfile: {
        organization_name: string;
        mosque_name: string;
        address: string | null;
        whatsapp_committee: string | null;
    };
}>();

const activeTab = ref<'remas' | 'mosque'>('remas');
const pageRootRef = ref<HTMLElement | null>(null);
const { observeAll } = useScrollReveal(pageRootRef);

watch(activeTab, async () => {
    await nextTick();
    observeAll();
});

const currentSection = computed<AboutSection>(() =>
    activeTab.value === 'mosque' ? props.mosqueAbout : props.about,
);

const currentTitle = computed(() =>
    activeTab.value === 'mosque'
        ? props.orgProfile.mosque_name
        : props.orgProfile.organization_name,
);

const missionItems = computed<string[]>(() => {
    const raw = currentSection.value.mission;
    if (!raw) return [];
    return raw
        .split(/\r?\n/)
        .map((line) => line.replace(/^[-•*]\s*/, '').trim())
        .filter((line) => line.length > 0);
});

const instagramUrl = computed<string | null>(() => {
    const raw = currentSection.value.social_instagram?.trim();
    if (!raw) return null;
    if (raw.startsWith('http://') || raw.startsWith('https://')) return raw;
    return `https://instagram.com/${raw.replace(/^@/, '')}`;
});

const waUrl = computed<string | null>(() => {
    const digits = (props.orgProfile.whatsapp_committee ?? '').replace(/\D+/g, '');
    if (!digits) return null;
    const normalized = digits.startsWith('0')
        ? `62${digits.slice(1)}`
        : digits.startsWith('8')
          ? `62${digits}`
          : digits;
    return `https://wa.me/${normalized}`;
});

const hasAnyContent = computed(() => {
    const s = currentSection.value;
    return Boolean(
        s.headline ||
            s.history ||
            s.vision ||
            missionItems.value.length > 0 ||
            s.officers.length > 0 ||
            s.maps_url ||
            s.social_instagram ||
            s.email,
    );
});
</script>

<template>
    <PublicLayout>
        <Head :title="`Tentang Kami — ${orgProfile.organization_name}`" />

        <div ref="pageRootRef" class="mx-auto max-w-5xl space-y-8 px-4 py-8 sm:px-6 lg:py-12">
            <!-- Header & Switcher Tab -->
            <div class="scroll-reveal flex flex-col items-center gap-5 text-center">
                <div class="inline-flex rounded-2xl border border-[#E7E5E4] bg-white p-1.5 shadow-sm">
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl px-5 text-sm font-bold transition"
                        :class="
                            activeTab === 'remas'
                                ? 'bg-[#065F46] text-white shadow-sm'
                                : 'text-[#57534E] hover:text-[#1C1917]'
                        "
                        @click="activeTab = 'remas'"
                    >
                        <Users class="h-4 w-4" />
                        {{ orgProfile.organization_name }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl px-5 text-sm font-bold transition"
                        :class="
                            activeTab === 'mosque'
                                ? 'bg-[#065F46] text-white shadow-sm'
                                : 'text-[#57534E] hover:text-[#1C1917]'
                        "
                        @click="activeTab = 'mosque'"
                    >
                        <Building2 class="h-4 w-4" />
                        {{ orgProfile.mosque_name }}
                    </button>
                </div>

                <div class="max-w-2xl space-y-2">
                    <h1 class="text-3xl font-extrabold tracking-tight text-[#1C1917] sm:text-4xl">
                        {{ currentSection.headline || currentTitle }}
                    </h1>
                    <p class="text-sm font-semibold text-[#065F46]">
                        {{ currentTitle }}
                        <template v-if="orgProfile.address"> • {{ orgProfile.address }}</template>
                    </p>
                </div>
            </div>

            <!-- Empty State jika profil belum diisi -->
            <div
                v-if="!hasAnyContent"
                :key="`empty-${activeTab}`"
                class="spotlight-card scroll-reveal rounded-3xl border border-[#E7E5E4] bg-white px-6 py-14 text-center"
                @mousemove="handleSpotlightMove"
            >
                <Building2 v-if="activeTab === 'mosque'" class="mx-auto mb-3 h-10 w-10 text-[#A8A29E]" />
                <Users v-else class="mx-auto mb-3 h-10 w-10 text-[#A8A29E]" />
                <h2 class="text-base font-extrabold text-[#1C1917]">
                    Profil {{ currentTitle }} Belum Dilengkapi
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-[#57534E]">
                    Pengurus dapat mengisi sejarah, visi, misi, dan susunan pengurus beserta fotonya melalui menu Pengaturan Aplikasi.
                </p>
            </div>

            <template v-else>
                <!-- Sejarah / Deskripsi -->
                <section
                    v-if="currentSection.history"
                    :key="`history-${activeTab}`"
                    class="spotlight-card scroll-reveal rounded-3xl border border-[#E7E5E4] bg-white p-6 shadow-sm sm:p-8"
                    @mousemove="handleSpotlightMove"
                >
                    <h2 class="mb-3 text-lg font-extrabold text-[#1C1917]">
                        Tentang {{ currentTitle }}
                    </h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[#44403C] sm:text-base">
                        {{ currentSection.history }}
                    </p>
                </section>

                <!-- Visi & Misi -->
                <div
                    v-if="currentSection.vision || missionItems.length > 0"
                    :key="`vm-${activeTab}`"
                    class="grid gap-5 md:grid-cols-2"
                >
                    <section
                        v-if="currentSection.vision"
                        class="spotlight-card scroll-reveal rounded-3xl border border-[#A7F3D0] bg-[#ECFDF5] p-6 sm:p-7"
                        @mousemove="handleSpotlightMove"
                    >
                        <div class="mb-3 flex items-center gap-2 text-[#065F46]">
                            <Target class="h-5 w-5" />
                            <h2 class="text-lg font-extrabold">Visi</h2>
                        </div>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-[#065F46]/90 sm:text-base">
                            {{ currentSection.vision }}
                        </p>
                    </section>

                    <section
                        v-if="missionItems.length > 0"
                        class="spotlight-card scroll-reveal rounded-3xl border border-[#E7E5E4] bg-white p-6 sm:p-7"
                        style="transition-delay: 80ms"
                        @mousemove="handleSpotlightMove"
                    >
                        <div class="mb-3 flex items-center gap-2 text-[#1C1917]">
                            <CheckCircle2 class="h-5 w-5 text-[#065F46]" />
                            <h2 class="text-lg font-extrabold">Misi</h2>
                        </div>
                        <ul class="space-y-2.5 text-sm text-[#44403C] sm:text-base">
                            <li
                                v-for="(item, idx) in missionItems"
                                :key="idx"
                                class="flex items-start gap-2.5"
                            >
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#065F46]" />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                    </section>
                </div>

                <!-- Susunan Pengurus + Foto -->
                <section
                    v-if="currentSection.officers.length > 0"
                    :key="`officers-${activeTab}`"
                    class="space-y-4"
                >
                    <div class="scroll-reveal flex items-center gap-2">
                        <Users class="h-5 w-5 text-[#065F46]" />
                        <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">
                            {{
                                activeTab === 'mosque'
                                    ? 'Susunan Pengurus Takmir Masjid'
                                    : 'Susunan Pengurus Remas'
                            }}
                        </h2>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="(officer, idx) in currentSection.officers"
                            :key="`${activeTab}-${idx}`"
                            class="spotlight-card scroll-reveal flex items-center gap-4 rounded-2xl border border-[#E7E5E4] bg-white p-4 shadow-sm"
                            :style="{ transitionDelay: `${Math.min(idx * 60, 300)}ms` }"
                            @mousemove="handleSpotlightMove"
                        >
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full border border-[#E7E5E4] bg-[#F5F5F4]">
                                <img
                                    v-if="officer.photo_url"
                                    :src="officer.photo_url"
                                    :alt="officer.name"
                                    class="h-full w-full object-cover"
                                />
                                <UserRound v-else class="h-8 w-8 text-[#A8A29E]" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-extrabold text-[#1C1917]">
                                    {{ officer.name }}
                                </p>
                                <p class="text-xs font-semibold text-[#065F46]">
                                    {{ officer.role }}
                                </p>
                            </div>
                        </article>
                    </div>
                </section>
            </template>

            <!-- Kontak & Lokasi -->
            <section
                class="spotlight-card scroll-reveal rounded-3xl border border-[#E7E5E4] bg-white p-6 shadow-sm sm:p-8"
                @mousemove="handleSpotlightMove"
            >
                <h2 class="mb-4 text-lg font-extrabold text-[#1C1917]">Kontak &amp; Lokasi</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <a
                        v-if="waUrl"
                        :href="waUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="spotlight-card flex items-center gap-3 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-3.5 text-sm font-bold text-[#065F46] hover:opacity-90"
                        @mousemove="handleSpotlightMove"
                    >
                        <Phone class="h-4 w-4 shrink-0" />
                        <span class="truncate">WhatsApp Panitia</span>
                    </a>

                    <a
                        v-if="currentSection.maps_url"
                        :href="currentSection.maps_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="spotlight-card flex items-center gap-3 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 text-sm font-bold text-[#1C1917] hover:border-[#065F46]/40"
                        @mousemove="handleSpotlightMove"
                    >
                        <MapPin class="h-4 w-4 shrink-0 text-[#065F46]" />
                        <span class="truncate">Google Maps</span>
                        <ExternalLink class="ml-auto h-3.5 w-3.5 text-[#78716C]" />
                    </a>

                    <a
                        v-if="instagramUrl"
                        :href="instagramUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="spotlight-card flex items-center gap-3 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 text-sm font-bold text-[#1C1917] hover:border-[#065F46]/40"
                        @mousemove="handleSpotlightMove"
                    >
                        <Instagram class="h-4 w-4 shrink-0 text-[#065F46]" />
                        <span class="truncate">{{ currentSection.social_instagram }}</span>
                    </a>

                    <a
                        v-if="currentSection.email"
                        :href="`mailto:${currentSection.email}`"
                        class="spotlight-card flex items-center gap-3 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 text-sm font-bold text-[#1C1917] hover:border-[#065F46]/40"
                        @mousemove="handleSpotlightMove"
                    >
                        <Mail class="h-4 w-4 shrink-0 text-[#065F46]" />
                        <span class="truncate">{{ currentSection.email }}</span>
                    </a>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>