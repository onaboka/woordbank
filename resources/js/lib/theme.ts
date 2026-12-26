import { nextTick, readonly, ref } from 'vue';

type Theme = 'light' | 'dark';

/** The same key is used in app.blade.php, which sets the theme before the first paint. */
const KEY = 'woordbank.theme';
const system = window.matchMedia('(prefers-color-scheme: dark)');

function chosen(): Theme | null {
    try {
        const theme = localStorage.getItem(KEY);
        return theme === 'dark' || theme === 'light' ? theme : null;
    } catch {
        return null;
    }
}

const current = ref<Theme>('light');

function show(next: Theme) {
    current.value = next;
    document.documentElement.dataset.theme = next;
}

let latest: ViewTransition | null = null;

/** The whole page fades at once. Old browsers and people who want less motion get the new theme directly. */
function fadeTo(next: Theme) {
    if (next === current.value) return;
    if (!document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        show(next);
        return;
    }
    const root = document.documentElement;
    root.classList.add('theme-fade');
    const fade = document.startViewTransition(async () => {
        show(next);
        await nextTick();
    });
    latest = fade;
    // A quick second click stops the first fade. That is not an error.
    fade.ready.catch(() => {});
    void fade.finished.finally(() => {
        if (latest === fade) root.classList.remove('theme-fade');
    });
}

/** Without a choice, the app follows the computer. */
const wanted = (): Theme => chosen() ?? (system.matches ? 'dark' : 'light');

export const theme = readonly(current);

export function toggleTheme(): void {
    const next = current.value === 'dark' ? 'light' : 'dark';
    try {
        localStorage.setItem(KEY, next);
    } catch {
        // The theme still changes, it is only not remembered.
    }
    fadeTo(next);
}

show(wanted());
system.addEventListener('change', () => fadeTo(wanted()));
// Another tab changed the theme.
window.addEventListener('storage', (event) => {
    if (event.key === KEY) fadeTo(wanted());
});
