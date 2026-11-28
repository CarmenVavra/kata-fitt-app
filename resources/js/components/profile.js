import { sendJson } from './http';

/**
 * Profil: Equipment-Schalter und Sound-Einstellungen werden sofort gespeichert.
 */
export default (config) => ({
    equipment: config.equipment, // { slug: bool }
    settings: config.settings, // { sound_gong, sound_countdown, reminder_enabled, volume }
    saving: false,
    error: '',

    async toggleEquipment(slug) {
        const active = !this.equipment[slug];
        this.equipment[slug] = active;
        try {
            await sendJson(`${config.equipmentUrl}/${slug}`, 'PUT', { active });
            this.error = '';
        } catch {
            this.equipment[slug] = !active;
            this.error = 'Speichern fehlgeschlagen. Bitte versuche es erneut.';
        }
    },

    async toggleSetting(key) {
        await this.save(key, !this.settings[key]);
    },

    async save(key, value) {
        const previous = this.settings[key];
        this.settings[key] = value;
        try {
            await sendJson(config.settingsUrl, 'PATCH', { [key]: value });
            this.error = '';
        } catch {
            this.settings[key] = previous;
            this.error = 'Speichern fehlgeschlagen. Bitte versuche es erneut.';
        }
    },
});
