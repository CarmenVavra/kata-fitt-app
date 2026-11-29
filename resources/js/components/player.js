import { Gong } from './sound';
import { sendJson } from './http';

const RING = 565.49; // 2πr bei r = 90

/**
 * Interaktiver Workout-Player: Countdown, Pause/Fortsetzen, +15 Sek., Überspringen,
 * Pausen zwischen Übungen, Gong & Countdown-Töne, Wake Lock und Wiederaufnahme nach Reload.
 */
export default (config) => ({
    items: config.items,
    index: 0,
    left: config.items[0]?.duration ?? 0,
    total: config.items[0]?.duration ?? 0,
    resting: false,
    running: true,
    soundOn: config.sound,
    countdownOn: config.countdown,
    elapsed: 0,
    finishing: false,
    swapping: false,
    swapMessage: '',
    timer: null,
    wakeLock: null,
    gong: new Gong(config.volume),
    storageKey: `katafit-player-${config.workoutId}`,

    init() {
        this.restore();
        this.timer = setInterval(() => this.tick(), 1000);
        this.requestWakeLock();
        this.preloadMedia();
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && this.running) this.requestWakeLock();
        });
        if (this.soundOn) this.gong.gong();
    },

    destroy() {
        clearInterval(this.timer);
        this.wakeLock?.release?.();
    },

    get current() {
        return this.items[this.index];
    },
    get next() {
        return this.items[this.index + 1] ?? null;
    },
    get clock() {
        return this.format(this.left);
    },
    get totalClock() {
        return this.format(this.total);
    },
    get dashOffset() {
        return RING * (1 - this.left / Math.max(1, this.total));
    },
    get nextText() {
        if (this.resting) return this.current ? `Gleich: ${this.current.name}` : '';
        if (!this.next) return 'Letzte Übung – gleich geschafft';
        const rest = this.current.rest;
        return rest > 0 ? `${rest} Sek. Pause → ${this.next.name}` : this.next.name;
    },

    format(n) {
        const s = Math.max(0, n);
        return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    },

    segmentState(i) {
        if (i < this.index) return 'done';
        if (i === this.index) return 'current';
        return 'open';
    },

    tick() {
        if (!this.running || this.finishing) return;
        this.elapsed++;
        this.left--;

        if (this.countdownOn && this.soundOn && this.left > 0 && this.left <= 3) {
            this.gong.beep();
        }
        if (this.left <= 0) {
            this.advance();
        }
        this.persist();
    },

    advance() {
        if (!this.resting && this.current.rest > 0 && this.next) {
            // Übung fertig → kurze Pause, Index zeigt schon die nächste Übung
            this.index++;
            this.resting = true;
            this.left = this.items[this.index - 1].rest;
            this.total = this.left;
            if (this.soundOn) this.gong.gong();
            return;
        }
        this.startNext(this.resting ? this.index : this.index + 1);
    },

    startNext(nextIndex) {
        this.resting = false;
        if (nextIndex >= this.items.length) {
            this.finish();
            return;
        }
        this.index = nextIndex;
        this.left = this.current.duration;
        this.total = this.left;
        if (this.soundOn) this.gong.gong();
    },

    togglePlay() {
        this.running = !this.running;
        if (this.running) this.requestWakeLock();
        this.persist();
    },

    addTime() {
        this.left += 15;
        this.total = Math.max(this.total, this.left);
        this.persist();
    },

    skip() {
        this.startNext(this.resting ? this.index : this.index + 1);
        this.persist();
    },

    /**
     * „Alternative für diesen Bereich“: aktuelle (bzw. in der Pause die kommende)
     * Übung gegen eine andere für denselben Körperbereich tauschen.
     */
    async alternative(easier = false) {
        if (this.swapping || !this.current) return;
        this.swapping = true;
        this.swapMessage = '';
        const index = this.index;
        try {
            const response = await sendJson(`${config.alternativeUrl}/${this.current.id}/alternative`, 'POST', { easier });
            this.items[index] = response.data;
            if (!this.resting && index === this.index) {
                this.left = this.current.duration;
                this.total = this.left;
            }
            this.swapMessage = easier ? `Leichter: ${this.current.name}` : `Getauscht: ${this.current.name}`;
            this.persist();
        } catch (error) {
            this.swapMessage = error.serverMessage ?? 'Tauschen hat nicht geklappt. Bitte versuche es erneut.';
        } finally {
            this.swapping = false;
        }
    },

    toggleSound() {
        this.soundOn = !this.soundOn;
        if (this.soundOn) this.gong.beep();
    },

    finish() {
        if (this.finishing) return;
        this.finishing = true;
        this.running = false;
        clearInterval(this.timer);
        try {
            window.sessionStorage.removeItem(this.storageKey);
        } catch {}
        this.$refs.duration.value = this.elapsed;
        this.$refs.completeForm.submit();
    },

    persist() {
        try {
            window.sessionStorage.setItem(
                this.storageKey,
                JSON.stringify({ index: this.index, left: this.left, total: this.total, resting: this.resting, elapsed: this.elapsed }),
            );
        } catch {}
    },

    restore() {
        try {
            const raw = window.sessionStorage.getItem(this.storageKey);
            if (!raw) return;
            const s = JSON.parse(raw);
            if (typeof s.index === 'number' && s.index < this.items.length) {
                Object.assign(this, { index: s.index, left: s.left, total: s.total, resting: s.resting, elapsed: s.elapsed });
            }
        } catch {}
    },

    /** Alle Clips dieser Einheit vorab cachen, damit das Training auch ohne Netz läuft. */
    async preloadMedia() {
        if (!('caches' in window)) return;
        const urls = this.items.flatMap((i) => [...(i.media?.sources ?? []).map((s) => s.src), i.media?.poster].filter(Boolean));
        if (urls.length === 0) return;
        try {
            const cache = await caches.open('katafit-media');
            for (const url of [...new Set(urls)]) {
                if (!(await cache.match(url))) await cache.add(url);
            }
        } catch {
            // Offline oder Speicher voll – Videos laden dann direkt vom Server
        }
    },

    async requestWakeLock() {
        try {
            if ('wakeLock' in navigator) {
                this.wakeLock = await navigator.wakeLock.request('screen');
            }
        } catch {
            // Wake Lock nicht erlaubt – Training läuft trotzdem
        }
    },
});
