import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import 'trix';

window.Alpine = Alpine;
Alpine.plugin(collapse);

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/* ---------- Password Vault ---------- */
Alpine.data('vault', (cfg) => ({
    unlocked: cfg.unlocked,
    until: cfg.until || 0,
    showUnlock: false,
    password: '',
    error: '',
    loading: false,
    pending: null,
    revealed: {},
    timers: {},
    remaining: '',
    init() {
        this.tick();
        setInterval(() => this.tick(), 1000);
    },
    tick() {
        if (!this.unlocked) return;
        const left = this.until - Math.floor(Date.now() / 1000);
        if (left <= 0) {
            this.unlocked = false;
            this.revealed = {};
            this.remaining = '';
            return;
        }
        this.remaining = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    },
    async unlock() {
        this.loading = true;
        this.error = '';
        try {
            const res = await fetch(cfg.unlockUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ password: this.password }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                this.error = res.status === 401 || res.status === 419
                    ? 'Sesi login habis. Muat ulang halaman (F5) lalu login kembali.'
                    : data.message || (res.status === 429 ? 'Terlalu banyak percobaan. Coba lagi nanti.' : 'Gagal membuka vault.');
                return;
            }
            this.unlocked = true;
            this.until = data.unlocked_until;
            this.password = '';
            this.showUnlock = false;
            this.tick();
            if (this.pending) {
                const p = this.pending;
                this.pending = null;
                this.fetchSecret(...p);
            }
        } finally {
            this.loading = false;
        }
    },
    async lock() {
        await fetch(cfg.lockUrl, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
        this.unlocked = false;
        this.revealed = {};
    },
    toggle(id, url, field = 'secret') {
        const key = id + ':' + field;
        if (this.revealed[key] !== undefined) {
            delete this.revealed[key];
            this.revealed = { ...this.revealed };
            return;
        }
        this.fetchSecret(id, url, field, 'reveal');
    },
    copy(id, url) {
        this.fetchSecret(id, url, 'secret', 'copy');
    },
    async fetchSecret(id, url, field, action) {
        if (!this.unlocked) {
            this.pending = [id, url, field, action];
            this.showUnlock = true;
            this.$nextTick(() => this.$refs.unlockInput?.focus());
            return;
        }
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify({ field, action }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 423) {
            this.unlocked = false;
            this.pending = [id, url, field, action];
            this.showUnlock = true;
            return;
        }
        if (!res.ok) {
            window.toast?.(res.status === 401 || res.status === 419 ? 'Sesi login habis. Muat ulang halaman lalu login kembali.' : data.message || 'Gagal mengambil data.', 'error');
            return;
        }
        const key = id + ':' + field;
        if (action === 'copy') {
            await this.writeClipboard(data.value);
            window.toast?.('Password disalin. Clipboard akan dibersihkan dalam 30 detik.');
            setTimeout(() => this.writeClipboard(' '), 30000);
            return;
        }
        this.revealed = { ...this.revealed, [key]: data.value };
        clearTimeout(this.timers[key]);
        this.timers[key] = setTimeout(() => {
            delete this.revealed[key];
            this.revealed = { ...this.revealed };
        }, 30000);
    },
    async writeClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
        } catch (e) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
    },
}));

/* ---------- Mode terang/gelap (pilihan disimpan di browser ini) ---------- */
document.addEventListener('click', (e) => {
    if (!e.target.closest?.('[data-theme-toggle]')) return;
    const root = document.documentElement;
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('smileit-tema', root.dataset.theme); } catch { /* mode privat */ }
});

/* ---------- Kolom cari di atas: langsung ke menu yang cocok, atau cari di semua data ---------- */
Alpine.data('quickSearch', (items) => ({
    open: false,
    term: '',
    hits: [],
    active: 0,
    type(value) {
        this.term = value.trim();
        const words = this.term.toLowerCase().split(/\s+/).filter(Boolean);
        this.hits = words.length ? items.filter((it) => words.every((w) => it.label.toLowerCase().includes(w))).slice(0, 5) : [];
        // Default tetap "cari di semua data", supaya Enter bekerja seperti biasa
        this.active = this.hits.length;
        this.open = this.term.length > 0;
    },
    move(step) {
        if (!this.open) return;
        const n = this.hits.length + 1;
        this.active = (this.active + step + n) % n;
    },
    go(e) {
        const hit = this.open && this.hits[this.active];
        if (!hit) return;
        e.preventDefault();
        window.location = hit.url;
    },
    shortcut(e) {
        const typing = e.target.closest?.('input, textarea, select, trix-editor, [contenteditable]');
        if ((e.key === '/' && !typing) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
            e.preventDefault();
            this.$refs.q.focus();
            this.$refs.q.select();
        }
    },
}));

/* ---------- Peta perangkat di dashboard: klik kotak membuka ringkasan di samping ---------- */
Alpine.data('deviceMap', (devices) => ({
    devices,
    openId: null,
    highlight: null,
    opener: null,
    get current() {
        return this.devices.find((d) => d.id === this.openId) || null;
    },
    get position() {
        return this.devices.findIndex((d) => d.id === this.openId) + 1;
    },
    show(id, e) {
        // Ctrl/klik tengah tetap membuka halaman perangkat di tab baru
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        this.opener = e.currentTarget;
        this.openId = id;
        this.$nextTick(() => this.$refs.close?.focus());
    },
    step(n) {
        const i = this.position - 1;
        this.openId = this.devices[(i + n + this.devices.length) % this.devices.length].id;
    },
    close() {
        if (this.openId === null) return;
        this.openId = null;
        this.opener?.focus();
    },
}));

/* ---------- Form lapor karyawan: satu langkah per layar ---------- */
Alpine.data('lapor', (first = 1, total = 3) => ({
    step: first,
    total,
    fields(step) {
        return Array.from(this.$root.querySelectorAll(`[data-step="${step}"] :is(input, select, textarea)`));
    },
    firstInvalid(step) {
        return this.fields(step).find((el) => el.willValidate && !el.checkValidity());
    },
    goTo(step) {
        this.step = step;
        this.$nextTick(() => {
            this.$root.scrollIntoView({ block: 'start' });
            this.$refs['judul' + step]?.focus({ preventScroll: true });
        });
    },
    next() {
        const bad = this.firstInvalid(this.step);
        if (bad) return bad.reportValidity();
        this.goTo(Math.min(this.step + 1, this.total));
    },
    enter(e) {
        // Tombol Enter di kolom isian = lanjut, bukan langsung kirim
        if (e.target.tagName !== 'INPUT' || this.step === this.total) return;
        e.preventDefault();
        this.next();
    },
    check(e) {
        for (let s = 1; s <= this.total; s++) {
            const bad = this.firstInvalid(s);
            if (!bad) continue;
            e.preventDefault();
            this.step = s;
            this.$nextTick(() => bad.reportValidity());
            return;
        }
    },
}));

/* ---------- Generator password ---------- */
window.generatePassword = (len = 16) => {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*-_=+';
    const arr = new Uint32Array(len);
    crypto.getRandomValues(arr);
    return Array.from(arr, (x) => chars[x % chars.length]).join('');
};

/* ---------- Upload gambar Trix ---------- */
document.addEventListener('trix-attachment-add', async (event) => {
    const attachment = event.attachment;
    if (!attachment.file) return;
    const editor = event.target;
    const url = editor.dataset.uploadUrl;
    if (!url || !attachment.file.type.startsWith('image/')) {
        attachment.remove();
        window.toast?.('Hanya gambar yang bisa disisipkan ke isi. Gunakan kolom Lampiran untuk file lain.', 'error');
        return;
    }
    const form = new FormData();
    const file = await shrinkImage(attachment.file);
    form.append('file', file, file.name);
    const xhr = new XMLHttpRequest();
    xhr.open('POST', url, true);
    xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.addEventListener('progress', (e) => attachment.setUploadProgress((e.loaded / e.total) * 100));
    xhr.addEventListener('load', () => {
        if (xhr.status >= 200 && xhr.status < 300) {
            const { url: src } = JSON.parse(xhr.responseText);
            attachment.setAttributes({ url: src, href: src });
        } else {
            attachment.remove();
            window.toast?.(xhr.status === 419 || xhr.status === 401 ? 'Sesi habis. Simpan teks Anda, muat ulang halaman, lalu coba lagi.' : 'Upload gambar gagal (format jpg/png/gif/webp, ukuran terlalu besar?).', 'error');
        }
    });
    xhr.send(form);
});
document.addEventListener('trix-file-accept', (e) => {
    if (!e.file.type.startsWith('image/')) e.preventDefault();
});

/* ---------- Toast ---------- */
window.toast = (message, type = 'success') => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
};

/* ---------- Konfirmasi hapus + cegah klik ganda (penyebab error 419 / data dobel) ---------- */
document.addEventListener('submit', (e) => {
    const form = e.target;
    const msg = form.dataset.confirm;
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
        return;
    }
    if (e.defaultPrevented || form.method.toLowerCase() === 'get' || form.dataset.noLock !== undefined) return;
    if (form.dataset.submitting) {
        e.preventDefault();
        return;
    }
    form.dataset.submitting = '1';
    form.querySelectorAll('button[type=submit], button:not([type]), input[type=submit]').forEach((b) => {
        b.disabled = true;
        b.classList.add('opacity-60', 'cursor-wait');
        if (b.dataset.loading) b.textContent = b.dataset.loading;
    });
});
// Bila pengguna kembali dengan tombol Back (halaman dari cache), aktifkan lagi tombolnya
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((f) => {
        delete f.dataset.submitting;
        f.querySelectorAll('button, input[type=submit]').forEach((b) => {
            b.disabled = false;
            b.classList.remove('opacity-60', 'cursor-wait');
        });
    });
});

document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

/* ---------- Ingat nama & no. HP pelapor di browser/HP ini (form tiket) ---------- */
document.querySelectorAll('form[data-remember]').forEach((form) => {
    const key = form.dataset.remember;
    const fields = (form.dataset.rememberFields || '').split(',').filter(Boolean);
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(key) || '{}'); } catch { saved = {}; }
    fields.forEach((name) => {
        const el = form.elements.namedItem(name);
        if (el && !el.value && saved[name]) el.value = saved[name];
    });
    form.addEventListener('submit', () => {
        const data = {};
        fields.forEach((name) => { const el = form.elements.namedItem(name); if (el && el.value) data[name] = el.value.trim(); });
        try { localStorage.setItem(key, JSON.stringify(data)); } catch { /* mode privat */ }
    });
});

/* ---------- Perkecil foto sebelum upload (foto HP sering > batas server) ---------- */
const shrinkImage = (file, maxSide = 1920, quality = 0.82) =>
    new Promise((resolve) => {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < 900 * 1024) return resolve(file);
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            canvas.toBlob((blob) => {
                URL.revokeObjectURL(url);
                if (!blob || blob.size >= file.size) return resolve(file);
                resolve(new File([blob], file.name.replace(/\.(png|webp|jpe?g)$/i, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
            }, 'image/jpeg', quality);
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
    });

document.addEventListener('change', async (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.files?.length || input.dataset.shrunk) return;
    if (typeof DataTransfer === 'undefined') return;
    const files = Array.from(input.files);
    if (!files.some((f) => f.type.startsWith('image/') && f.size >= 900 * 1024)) return;
    const form = input.form;
    form?.querySelectorAll('button').forEach((b) => (b.disabled = true));
    try {
        const out = await Promise.all(files.map((f) => shrinkImage(f)));
        const dt = new DataTransfer();
        out.forEach((f) => dt.items.add(f));
        input.dataset.shrunk = '1';
        input.files = dt.files;
    } catch (err) {
        /* biarkan file asli */
    } finally {
        delete input.dataset.shrunk;
        form?.querySelectorAll('button').forEach((b) => (b.disabled = false));
    }
    // Peringatan bila masih melebihi batas server
    const limit = Number(input.dataset.maxKb || 0) * 1024;
    if (limit && Array.from(input.files).some((f) => f.size > limit)) {
        window.toast?.('Ada file melebihi batas ' + Math.round(limit / 1024 / 1024 * 10) / 10 + ' MB. Perkecil file tersebut.', 'error');
    }
});

Alpine.start();
