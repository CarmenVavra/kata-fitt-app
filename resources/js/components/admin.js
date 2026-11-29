/**
 * Verwaltung: Einladungslinks kopieren und teilen.
 */
export default () => ({
    copied: null,
    announce: '',
    timer: null,

    async copy(text, key) {
        const ok = await writeClipboard(text);
        this.copied = ok ? key : null;
        this.announce = ok ? 'In die Zwischenablage kopiert.' : 'Kopieren nicht möglich – bitte manuell markieren.';
        clearTimeout(this.timer);
        this.timer = setTimeout(() => {
            this.copied = null;
        }, 2000);
    },

    async share(text, key) {
        if (navigator.share) {
            try {
                await navigator.share({ title: 'Einladung zu KataFit', text });
                return;
            } catch (e) {
                if (e?.name === 'AbortError') return;
            }
        }
        // Kein Teilen-Menü (z. B. Desktop): ganze Nachricht kopieren
        await this.copy(text, key);
        this.announce = 'Nachricht kopiert – du kannst sie jetzt in WhatsApp, Signal oder E-Mail einfügen.';
    },
});

async function writeClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch {
            ok = false;
        }
        area.remove();
        return ok;
    }
}
