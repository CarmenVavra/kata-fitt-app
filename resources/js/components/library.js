const emptyForm = (defaults) => ({
    id: null,
    name: '',
    category: 'strength',
    equipment_slug: defaults.gear,
    region: defaults.region,
    regions: [],
    joints: [],
    difficulty_level: 2,
    load_level: 'moderate',
    duration_seconds: 40,
    reps: '',
    focus: '',
    steps_text: '',
    tips: ['', '', ''],
});

/**
 * Dojo / Übungs-Bibliothek: Suche + UND-verknüpfte Filter (Kategorie, Gerät, Körperbereich),
 * Detail-Overlay, eigene Übungen (Formular) und Übungs-Generator.
 */
export default (config) => ({
    exercises: config.exercises,
    category: 'all',
    gear: 'all',
    region: 'all',
    query: '',
    openId: null,
    form: null, // eigene Übung anlegen/bearbeiten
    generator: false,
    confirmRemove: false,
    exerciseUrl: config.exerciseUrl,

    init() {
        const params = new URLSearchParams(window.location.search);
        const open = params.get('uebung');
        if (open && this.exercises.some((e) => e.slug === open)) this.openId = open;

        // Nach Validierungsfehlern das passende Formular wieder öffnen
        if (config.formOld) this.form = { ...emptyForm(config.defaults), ...config.formOld };
        if (config.generatorOpen) this.generator = true;
    },

    get filtered() {
        const q = this.query.trim().toLowerCase();
        return this.exercises.filter(
            (e) =>
                (this.category === 'all' || e.category === this.category) &&
                (this.gear === 'all' || e.equipment_slugs.includes(this.gear)) &&
                (this.region === 'all' || e.regions.includes(this.region)) &&
                (!q || e.name.toLowerCase().includes(q)),
        );
    },

    get detail() {
        return this.exercises.find((e) => e.slug === this.openId) ?? null;
    },

    open(slug) {
        this.openId = slug;
        this.confirmRemove = false;
    },

    close() {
        this.openId = null;
        this.confirmRemove = false;
    },

    closeAll() {
        if (this.form) this.form = null;
        else if (this.generator) this.generator = false;
        else this.close();
    },

    newExercise() {
        this.form = emptyForm(config.defaults);
    },

    editExercise(e) {
        this.form = {
            id: e.id,
            name: e.name,
            category: e.category,
            equipment_slug: e.gear_slug,
            region: e.regions[0] ?? config.defaults.region,
            regions: e.regions.slice(1),
            joints: [...(e.joints ?? [])],
            difficulty_level: e.difficulty,
            load_level: e.load_level,
            duration_seconds: e.duration,
            reps: e.reps ?? '',
            focus: e.focus,
            steps_text: e.steps.join('\n'),
            tips: [...e.tips, '', '', ''].slice(0, 3),
        };
        this.openId = null;
    },

    formAction() {
        return this.form?.id ? `${this.exerciseUrl}/${this.form.id}` : this.exerciseUrl;
    },
});
