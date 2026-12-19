<?php

namespace Database\Seeders;

use App\Models\DeviceCategory;
use App\Models\KbCategory;
use App\Models\Location;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $ngagel = Location::updateOrCreate(['code' => 'NGL'], ['name' => 'Kantor Ngagel', 'type' => 'kantor_utama', 'is_active' => true]);
        $rungkut = Location::updateOrCreate(['code' => 'RKT'], ['name' => 'Kantor Rungkut', 'type' => 'kantor_utama', 'is_active' => true]);
        Location::updateOrCreate(['code' => 'MSI'], ['name' => 'Subcabang MSI', 'type' => 'subcabang', 'is_active' => true]);
        Location::updateOrCreate(['code' => 'SMK'], ['name' => 'Subcabang SMK', 'type' => 'subcabang', 'is_active' => true]);

        $categories = [
            'PC' => 'Komputer / PC', 'LPT' => 'Laptop', 'SRV' => 'Server', 'NAS' => 'NAS / Storage', 'PRN' => 'Printer / Mesin Cetak',
            'CAM' => 'CCTV (Kamera)', 'NVR' => 'NVR / DVR', 'MTK' => 'MikroTik / Router', 'SW' => 'Switch', 'AP' => 'Access Point',
            'CPE' => 'CPE / Radio Wireless', 'MDM' => 'Modem / ONT ISP', 'UPS' => 'UPS', 'MON' => 'Monitor', 'SCN' => 'Scanner',
            'OTH' => 'Perangkat Lainnya',
        ];
        foreach ($categories as $code => $name) {
            DeviceCategory::updateOrCreate(['code' => $code], ['name' => $name]);
        }

        $kb = [
            'serah-terima' => ['Handbook & Serah Terima', 1], 'sop' => ['SOP IT Support', 2], 'troubleshooting' => ['Troubleshooting', 3],
            'jaringan' => ['Jaringan & MikroTik', 4], 'vpn' => ['VPN & Koneksi Antar Kantor', 5], 'server' => ['Server & Storage', 6],
            'cctv' => ['CCTV', 7], 'printer' => ['Printer & Mesin Cetak', 8], 'software' => ['Instalasi Software', 9], 'backup' => ['Backup & Recovery', 10],
        ];
        foreach ($kb as $slug => [$name, $order]) {
            KbCategory::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $order]);
        }
    }
}
