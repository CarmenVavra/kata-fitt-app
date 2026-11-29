import { sendJson } from './http';

const slugify = (value) =>
    String(value ?? '')
        .toLowerCase()
        .replace(/ä/g, 'ae')
        .replace(/ö/g, 'oe')
        .replace(/ü/g, 'ue')
        .replace(/ß/g, 'ss')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

/**
 * Profil: Geräte-Verwaltung (Schalter sofort per JSON, Formular per Sheet)
 * und Sound-Einstellungen.
 */
export default (config) => ({
    equipment: config.equipment, // { id: bool }
    devices: config.devices, // [{ id, name, slug, description, is_active }]
    systemSlugs: config.systemSlugs,
    equipmentUrl: config.equipmentUrl,
    settings: config.settings, // { sound_gong, sound_countdown, reminder_enabled, volume }
    device: null, // Formular-Zustand (null = geschlossen)
    confirmDelete: false,
    saving: false,
    error: '',

    init() {
        // Nach Validierungsfehlern das Formular mit den Eingaben wieder öffnen
        if (config.deviceOld) {
            this.device = { ...config.deviceOld };
        }
    },

    slugify,

    isSystem(device) {
        const original = device.id ? this.devices.find((d) => d.id === device.id) : null;
        return original !== null && original !== undefined && this.systemSlugs.includes(original.slug);
    },

    deviceUrl(device) {
        return device.id ? `${this.equipmentUrl}/${device.id}` : this.equipmentUrl;
    },

    openDevice(id) {
        const found = id === null ? null : this.devices.find((d) => d.id === id);
        this.device = found
            ? { ...found, description: found.description ?? '', is_active: this.equipment[found.id] }
            : { id: null, name: '', slug: '', description: '', is_active: true };
        this.confirmDelete = false;
    },

    closeDevice() {
        this.device = null;
        this.confirmDelete = false;
    },

    async toggleEquipment(id) {
        const active = !this.equipment[id];
        this.equipment[id] = active;
        try {
            await sendJson(`${this.equipmentUrl}/${id}/aktiv`, 'PATCH', { active });
            this.error = '';
        } catch {
            this.equipment[id] = !active;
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
