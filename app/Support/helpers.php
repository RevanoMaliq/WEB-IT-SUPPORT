<?php

if (! function_exists('badge_class')) {
    /** Kelas warna badge berdasarkan nilai status/kondisi/prioritas. */
    function badge_class(?string $value): string
    {
        return match ($value) {
            'baik', 'aktif', 'resolved', 'selesai', 'published' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
            'closed', 'nonaktif', 'dibatalkan', 'draft', 'rendah' => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
            'perlu_perhatian', 'pending', 'ditunda', 'sedang', 'berlanjut', 'cadangan', 'dipinjam' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
            'rusak', 'kritis', 'gangguan' => 'bg-red-50 text-red-700 ring-1 ring-red-200',
            'tinggi', 'dalam_perbaikan' => 'bg-orange-50 text-orange-700 ring-1 ring-orange-200',
            'open', 'in_progress', 'dijadwalkan' => 'bg-royal-50 text-royal-700 ring-1 ring-royal-200',
            'admin' => 'bg-navy-800 text-white',
            'staff' => 'bg-royal-100 text-royal-800',
            'management' => 'bg-gray-200 text-gray-700',
            default => 'bg-navy-50 text-navy-700 ring-1 ring-navy-100',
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
