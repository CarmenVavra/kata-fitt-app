/**
 * Dojo / Übungs-Bibliothek: Suche + UND-verknüpfte Filter (Kategorie, Gerät) + Detail-Overlay.
 */
export default (config) => ({
    exercises: config.exercises,
    category: 'all',
    gear: 'all',
    query: '',
    openId: null,

    init() {
        const params = new URLSearchParams(window.location.search);
        const open = params.get('uebung');
        if (open && this.exercises.some((e) => e.slug === open)) this.openId = open;
    },

    get filtered() {
        const q = this.query.trim().toLowerCase();
        return this.exercises.filter(
            (e) =>
                (this.category === 'all' || e.category === this.category) &&
                (this.gear === 'all' || e.equipment_slugs.includes(this.gear)) &&
                (!q || e.name.toLowerCase().includes(q)),
        );
    },

    get detail() {
        return this.exercises.find((e) => e.slug === this.openId) ?? null;
    },

    open(slug) {
        this.openId = slug;
    },

    close() {
        this.openId = null;
    },
});
