import Alpine from 'alpinejs';

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

Alpine.data('formMasuk', (config = {}) => ({
    email: config.email || '',
    password: '',
    remember: false,
    showPassword: false,
    errors: { email: config.serverError || '', password: '' },
    attempts: 0,
    lockSeconds: 0,

    get locked() {
        return this.lockSeconds > 0;
    },

    get lockMessage() {
        return `Terlalu banyak percobaan, coba lagi dalam ${Math.ceil(this.lockSeconds / 60)} menit.`;
    },

    validate() {
        this.errors = { email: '', password: '' };
        const email = this.email.trim().toLowerCase();

        if (!email) {
            this.errors.email = 'Email wajib diisi.';
        } else if (!EMAIL_RE.test(email)) {
            this.errors.email = 'Format email tidak valid.';
        }

        if (!this.password) {
            this.errors.password = 'Password wajib diisi.';
        } else if (this.password.length < 6) {
            this.errors.password = 'Password minimal 8 karakter.';
        }

        return !this.errors.email && !this.errors.password;
    },

    submit() {
        if (this.locked) return;

        if (!this.validate()) {
            if (++this.attempts >= 5) {
                this.lock(180);
            }
            return;
        }

        this.$refs.form.submit();
    },

    lock(seconds) {
        this.lockSeconds = seconds;
        const timer = setInterval(() => {
            if (--this.lockSeconds <= 0) {
                clearInterval(timer);
                this.attempts = 0;
            }
        }, 1000);
    },
}));
