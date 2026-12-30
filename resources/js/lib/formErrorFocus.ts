import { nextTick } from 'vue';

export type FormErrors = Record<string, string | string[] | undefined>;

export const FIELD_ERROR_CLASS =
    'border-[#DC2626] ring-2 ring-[#DC2626]/20 focus:border-[#DC2626] focus:ring-[#DC2626]/25';

export const FIELD_DEFAULT_CLASS =
    'border-[#E7E5E4] focus:border-[#065F46] focus:ring-2 focus:ring-[#065F46]/15';

const FOCUSABLE_SELECTOR = [
    'input:not([type="hidden"]):not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'button:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

function isVisible(el: HTMLElement): boolean {
    if (el.hidden) return false;
    const style = window.getComputedStyle(el);
    return (
        style.display !== 'none' &&
        style.visibility !== 'hidden' &&
        el.getClientRects().length > 0
    );
}

function isDirectlyFocusable(el: HTMLElement): boolean {
    return el.matches(FOCUSABLE_SELECTOR) && isVisible(el);
}

function findFocusableTarget(container: HTMLElement): HTMLElement | null {
    if (isDirectlyFocusable(container)) {
        return container;
    }
    const candidates = Array.from(container.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR));
    return candidates.find((el) => isVisible(el)) ?? null;
}

function pulseHighlight(target: HTMLElement): void {
    const prefersReducedMotion =
        typeof window !== 'undefined' &&
        window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion || typeof target.animate !== 'function') {
        return;
    }

    try {
        target.animate(
            [
                { boxShadow: '0 0 0 0 rgba(220, 38, 38, 0)' },
                { boxShadow: '0 0 0 4px rgba(220, 38, 38, 0.35)' },
                { boxShadow: '0 0 0 0 rgba(220, 38, 38, 0)' },
            ],
            {
                duration: 1200,
                iterations: 2,
                easing: 'ease-in-out',
            },
        );
    } catch {
        // Aman diabaikan bila browser tidak mendukung Web Animations API
    }
}

export async function focusFirstFormError(
    container: HTMLElement | null | undefined,
    errors: FormErrors,
): Promise<boolean> {
    await nextTick();

    if (typeof window === 'undefined' || !container) return false;

    const errorKeys = Object.keys(errors).filter((key) => {
        const value = errors[key];
        return Array.isArray(value) ? value.length > 0 : Boolean(value);
    });

    if (errorKeys.length === 0) return false;

    const errorKeySet = new Set(errorKeys);

    // 1. Cari elemen ber-atribut data-error-key sesuai urutan tampilan di DOM
    const keyedElements = Array.from(container.querySelectorAll<HTMLElement>('[data-error-key]'));
    let matched: HTMLElement | null =
        keyedElements.find((el) => {
            const key = el.dataset.errorKey;
            return Boolean(key && errorKeySet.has(key));
        }) ?? null;

    // 2. Fallback: input pertama yang memiliki aria-invalid="true"
    if (!matched) {
        matched = container.querySelector<HTMLElement>('[aria-invalid="true"]');
    }

    // 3. Fallback: banner/pesan error ber-atribut data-field-error
    if (!matched) {
        matched = container.querySelector<HTMLElement>('[data-field-error]');
    }

    if (!matched) return false;

    const scrollTarget = matched.closest<HTMLElement>('[data-error-wrapper]') ?? matched;
    scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });

    const focusTarget = findFocusableTarget(matched) ?? findFocusableTarget(scrollTarget);
    if (focusTarget) {
        focusTarget.focus({ preventScroll: true });
        pulseHighlight(focusTarget);
    } else {
        pulseHighlight(scrollTarget);
    }

    return true;
}