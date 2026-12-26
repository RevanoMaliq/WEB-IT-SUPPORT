<?php

if (! function_exists('badge_class')) {
    /** Kelas tampilan status/kondisi/prioritas: kotak warna kecil + teks (lihat .st di app.css). Peran & jenis memakai label biasa. */
    function badge_class(?string $value): string
    {
        return match ($value) {
            'baik', 'aktif', 'resolved', 'selesai', 'published' => 'st st-ok',
            'closed', 'nonaktif', 'dibatalkan', 'draft', 'rendah' => 'st st-off',
            'perlu_perhatian', 'pending', 'ditunda', 'sedang', 'berlanjut', 'cadangan', 'dipinjam' => 'st st-warn',
            'rusak', 'kritis', 'gangguan' => 'st st-bad',
            'tinggi' => 'st st-high',
            'open', 'in_progress', 'dijadwalkan', 'dalam_perbaikan' => 'st st-prog',
            'admin' => 'badge bg-royal-100 text-royal-800',
            'staff', 'management' => 'badge bg-navy-100 text-navy-800',
            default => 'badge bg-navy-50 text-navy-700',
        };
    }
}

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal Indonesia singkat. */
    function tgl($date, string $format = 'd M Y'): string
    {
        return $date ? \Illuminate\Support\Carbon::parse($date)->translatedFormat($format) : '-';
    }
}

if (! function_exists('ini_bytes')) {
    /** Ubah nilai php.ini seperti "2M" / "1G" menjadi byte. */
    function ini_bytes(string|false|null $value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-1') {
            return PHP_INT_MAX;
        }
        $num = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $num * 1024 ** 3,
            'm' => $num * 1024 ** 2,
            'k' => $num * 1024,
            default => $num,
        };
    }
}

if (! function_exists('upload_limit_kb')) {
    /** Batas upload efektif per file (KB): nilai terkecil dari konfigurasi aplikasi dan php.ini server. */
    function upload_limit_kb(): int
    {
        $php = min(ini_bytes(ini_get('upload_max_filesize')), ini_bytes(ini_get('post_max_size')));

        return (int) max(1, min((int) config('smileit.upload.max_kb'), intdiv($php, 1024)));
    }
}

if (! function_exists('human_kb')) {
    function human_kb(int $kb): string
    {
        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', '.'), '0'), ',').' MB' : $kb.' KB';
    }
}

if (! function_exists('wa_link')) {
    /** Link chat WhatsApp dari nomor HP Indonesia (08xx / 628xx / +628xx). Null bila bukan nomor HP. */
    function wa_link(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($digits, '08')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match('/^628\d{7,12}$/', $digits) ? 'https://wa.me/'.$digits : null;
    }
}
