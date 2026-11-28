import { sendJson, storageSet } from './http';

/**
 * Dark/Light-Umschalter. Speichert lokal (sofort, ohne Flackern beim nächsten Laden)
 * und – falls angemeldet – zusätzlich im Profil.
 */
export default () => ({
    theme: document.documentElement.dataset.theme || 'dark',

    init() {
        window.addEventListener('katafit:theme', (event) => {
            this.theme = event.detail;
        });
    },

    set(theme) {
        if (theme !== 'dark' && theme !== 'light') return;
        this.theme = theme;
        document.documentElement.dataset.theme = theme;
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', theme === 'dark' ? '#0F1117' : '#F8FAFC');
        storageSet('katafit-theme', theme);
        window.dispatchEvent(new CustomEvent('katafit:theme', { detail: theme }));

        const url = document.querySelector('meta[name="settings-url"]')?.getAttribute('content');
        if (url) {
            sendJson(url, 'PATCH', { theme }).catch(() => {});
        }
    },
});
