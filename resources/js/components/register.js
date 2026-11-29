/**
 * Registrierung in drei Schritten (Konto → Training → optional Equipment) in einem Formular.
 */
export default (config) => ({
    step: config.step,
    selected: config.selected, // Array von Slugs
    errors: {},

    toggle(slug) {
        this.selected = this.selected.includes(slug) ? this.selected.filter((s) => s !== slug) : [...this.selected, slug];
    },

    isOn(slug) {
        return this.selected.includes(slug);
    },

    toStep2() {
        const form = this.$root.querySelector('form');
        const fields = ['code', 'first_name', 'last_name', 'email', 'password', 'password_confirmation'];
        this.errors = {};

        fields.forEach((name) => {
            const input = form.elements[name];
            if (input && !input.checkValidity()) {
                this.errors[name] = input.validationMessage;
            }
        });

        const pw = form.elements.password?.value ?? '';
        const pw2 = form.elements.password_confirmation?.value ?? '';
        if (pw.length >= 8 && pw !== pw2) {
            this.errors.password_confirmation = 'Die Passwörter stimmen nicht überein.';
        }

        if (Object.keys(this.errors).length === 0) {
            this.goTo(2);
        }
    },

    toStep3() {
        const ack = this.$root.querySelector('form').elements.health_ack;
        if (ack && !ack.checked) {
            this.errors = { ...this.errors, health_ack: true };
            ack.focus();
            return;
        }
        this.goTo(3);
    },

    goTo(step) {
        this.step = step;
        this.$nextTick(() => this.$root.querySelectorAll('h1')[step - 1]?.focus());
    },
});
