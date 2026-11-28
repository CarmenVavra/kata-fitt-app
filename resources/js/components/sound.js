/**
 * Synthetischer Gong & Countdown-Töne über die Web Audio API (keine Audiodateien nötig).
 */
const VOLUME = { 1: 0.15, 2: 0.35, 3: 0.7 };

export class Gong {
    constructor(volumeLevel = 2) {
        this.ctx = null;
        this.gain = VOLUME[volumeLevel] ?? VOLUME[2];
    }

    ensure() {
        if (!this.ctx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            this.ctx = new Ctx();
        }
        if (this.ctx.state === 'suspended') {
            this.ctx.resume();
        }
        return this.ctx;
    }

    tone(freq, start, duration, peak, type = 'sine') {
        const ctx = this.ctx;
        const osc = ctx.createOscillator();
        const amp = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, start);
        amp.gain.setValueAtTime(0.0001, start);
        amp.gain.exponentialRampToValueAtTime(peak, start + 0.01);
        amp.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        osc.connect(amp).connect(ctx.destination);
        osc.start(start);
        osc.stop(start + duration + 0.05);
    }

    /** Weicher, nachklingender Gong (Start/Ende einer Übung). */
    gong() {
        const ctx = this.ensure();
        if (!ctx) return;
        const t = ctx.currentTime;
        this.tone(196, t, 2.2, this.gain);
        this.tone(392, t, 1.6, this.gain * 0.45);
        this.tone(587, t, 1.1, this.gain * 0.2, 'triangle');
    }

    /** Kurzer Piepton (letzte 3 Sekunden). */
    beep() {
        const ctx = this.ensure();
        if (!ctx) return;
        this.tone(880, ctx.currentTime, 0.14, this.gain * 0.6);
    }
}
