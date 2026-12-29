<script lang="ts">
import { ref } from 'vue';

// State bersama agar tombol di desktop dan mobile selalu sinkron
const isDark = ref(false);
let initialized = false;

function getStoredTheme(): 'light' | 'dark' {
    try {
        const stored = localStorage.getItem('appearance');
        if (stored === 'dark' || stored === 'light') {
            return stored;
        }
    } catch {
        // Abaikan jika localStorage diblokir browser
    }

    const match = document.cookie.match(/(?:^|;\s*)appearance=(dark|light)(?:;|$)/);
    if (match && (match[1] === 'dark' || match[1] === 'light')) {
        return match[1];
    }

    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

function persistTheme(theme: 'light' | 'dark'): void {
    try {
        localStorage.setItem('appearance', theme);
    } catch {
        // Abaikan jika localStorage diblokir browser
    }
    document.cookie = `appearance=${theme};path=/;max-age=31536000;SameSite=Lax`;
}

function updateThemeColorMeta(dark: boolean): void {
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.setAttribute('content', dark ? '#0C0A09' : '#065F46');
    }
}

function applyThemeClass(dark: boolean): void {
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
    isDark.value = dark;
    updateThemeColorMeta(dark);
}

function syncInitialTheme(): void {
    if (typeof document === 'undefined') return;
    applyThemeClass(getStoredTheme() === 'dark');
    initialized = true;
}
</script>

<script setup lang="ts">
import { Moon, Sun } from 'lucide-vue-next';
import { onMounted } from 'vue';

type ViewTransitionDoc = Document & {
    startViewTransition?: (callback: () => void) => {
        ready: Promise<void>;
        finished: Promise<void>;
    };
};

onMounted(() => {
    if (!initialized) {
        syncInitialTheme();
    } else {
        isDark.value = document.documentElement.classList.contains('dark');
    }
});

const toggleTheme = (event: MouseEvent): void => {
    const nextDark = !isDark.value;
    const nextTheme = nextDark ? 'dark' : 'light';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const doc = document as ViewTransitionDoc;

    const commit = () => {
        applyThemeClass(nextDark);
        persistTheme(nextTheme);
    };

    if (reduceMotion) {
        commit();
        return;
    }

    // Animasi gelombang lingkaran (View Transitions API)
    if (typeof doc.startViewTransition === 'function') {
        const btn = event.currentTarget as HTMLElement | null;
        const rect = btn?.getBoundingClientRect();
        const x = rect ? rect.left + rect.width / 2 : event.clientX;
        const y = rect ? rect.top + rect.height / 2 : event.clientY;
        const endRadius = Math.hypot(
            Math.max(x, window.innerWidth - x),
            Math.max(y, window.innerHeight - y),
        );

        try {
            const transition = doc.startViewTransition(commit);

            transition.ready
                .then(() => {
                    document.documentElement.animate(
                        {
                            clipPath: [
                                `circle(0px at ${x}px ${y}px)`,
                                `circle(${endRadius}px at ${x}px ${y}px)`,
                            ],
                        },
                        {
                            duration: 450,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            pseudoElement: '::view-transition-new(root)',
                        },
                    );
                })
                .catch(() => {
                    // Perubahan tema tetap selesai tanpa error di console
                });

            return;
        } catch {
            // Lanjut ke fallback transisi warna CSS di bawah
        }
    }

    // Fallback transisi warna halus untuk browser lama
    const root = document.documentElement;
    root.classList.add('theme-transitioning');
    commit();
    window.setTimeout(() => {
        root.classList.remove('theme-transitioning');
    }, 380);
};
</script>

<template>
    <button
        type="button"
        class="group relative inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-xl border border-[#E7E5E4] bg-white text-[#57534E] transition-all duration-200 hover:border-[#065F46]/40 hover:bg-[#ECFDF5] hover:text-[#065F46] active:scale-95"
        :aria-label="isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
        :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
        :aria-pressed="isDark"
        @click="toggleTheme"
    >
        <Transition
            mode="out-in"
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="scale-50 -rotate-90 opacity-0"
            enter-to-class="scale-100 rotate-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="scale-100 rotate-0 opacity-100"
            leave-to-class="scale-50 rotate-90 opacity-0"
        >
            <Sun
                v-if="isDark"
                key="sun"
                class="h-4 w-4 text-[#FBBF24] transition-transform duration-300 group-hover:rotate-12"
            />
            <Moon
                v-else
                key="moon"
                class="h-4 w-4 transition-transform duration-300 group-hover:-rotate-12"
            />
        </Transition>
    </button>
</template>