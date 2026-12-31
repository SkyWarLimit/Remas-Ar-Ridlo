import { onBeforeUnmount, onMounted, type Ref } from 'vue';

export function handleSpotlightMove(event: MouseEvent): void {
    const target = event.currentTarget as HTMLElement | null;
    if (!target) return;

    const rect = target.getBoundingClientRect();
    const x = event.clientX - rect.left;
    const y = event.clientY - rect.top;

    target.style.setProperty('--spotlight-x', `${x}px`);
    target.style.setProperty('--spotlight-y', `${y}px`);
}

export function useScrollReveal(containerRef: Ref<HTMLElement | null>) {
    let observer: IntersectionObserver | null = null;

    const revealImmediately = (elements: NodeListOf<HTMLElement>) => {
        elements.forEach((el) => el.classList.add('is-revealed'));
    };

    const observeAll = () => {
        const root = containerRef.value;
        if (!root) return;

        const elements = root.querySelectorAll<HTMLElement>('.scroll-reveal:not(.is-revealed)');
        if (elements.length === 0) return;

        const prefersReduced =
            typeof window !== 'undefined' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (prefersReduced || typeof IntersectionObserver === 'undefined') {
            revealImmediately(elements);
            return;
        }

        if (!observer) {
            observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-revealed');
                            observer?.unobserve(entry.target);
                        }
                    });
                },
                {
                    threshold: 0.1,
                    rootMargin: '0px 0px -36px 0px',
                },
            );
        }

        elements.forEach((el) => observer?.observe(el));
    };

    onMounted(() => {
        observeAll();
    });

    onBeforeUnmount(() => {
        observer?.disconnect();
        observer = null;
    });

    return {
        observeAll,
    };
}