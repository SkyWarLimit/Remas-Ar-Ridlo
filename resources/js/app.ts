import { createInertiaApp } from '@inertiajs/vue3';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Remas Ar-Ridlo';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [StaffLayout, SettingsLayout];
            default:
                return null;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#059669',
    },
});

// This will listen for flash toast data from the server...
initializeFlashToast();

// Registrasi PWA Service Worker (hanya saat hasil build produksi & konteks aman)
function registerServiceWorker(): void {
    const isLocalhost = ['localhost', '127.0.0.1'].includes(window.location.hostname);

    if (
        !import.meta.env.PROD ||
        !('serviceWorker' in navigator) ||
        (!window.isSecureContext && !isLocalhost)
    ) {
        return;
    }

    const register = () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch((err) => {
            console.warn('SW registration failed:', err);
        });
    };

    if (document.readyState === 'complete') {
        register();
    } else {
        window.addEventListener('load', register, { once: true });
    }
}

registerServiceWorker();