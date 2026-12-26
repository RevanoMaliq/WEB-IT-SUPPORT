{{-- Pasang mode terang/gelap sebelum halaman digambar, supaya tidak berkedip. Pilihan disimpan di browser ini. --}}
<script>
    try {
        var tema = localStorage.getItem('smileit-tema');
        if (tema === 'light' || tema === 'dark') document.documentElement.dataset.theme = tema;
    } catch (e) { /* mode privat */ }
    // Penanda browser yang menjalankan app.js; tanpa ini form lapor tampil utuh tanpa langkah (lihat app.css)
    if ('noModule' in HTMLScriptElement.prototype) document.documentElement.classList.add('js');
</script>
