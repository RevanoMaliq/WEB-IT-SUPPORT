<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\IpAddress;
use App\Models\Issue;
use App\Models\Location;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\VaultEntry;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH untuk demo online / portofolio (DEMO_MODE=true).
 * Semua nama, IP, dan password di sini fiktif. Jangan dipakai untuk data asli.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'demo12345';

    public function run(): void
    {
        $admin = $this->user('Admin Demo', 'admin@demo.test', 'admin');
        $staff = $this->user('Staff IT Demo', 'staff@demo.test', 'staff');
        $this->user('Manajemen Demo', 'manajemen@demo.test', 'management');

        if (Device::exists()) {
            return;
        }
        auth()->login($admin);

        $loc = Location::pluck('id', 'code');
        $cat = DeviceCategory::pluck('id', 'code');

        $devices = [
            ['NGL-PC-001', 'PC Admin Kasir', 'PC', 'NGL', 'Lenovo', 'ThinkCentre M70s', '192.168.10.21', 'Rina (Kasir)', 'baik'],
            ['NGL-PRN-001', 'Printer A3 Produksi', 'PRN', 'NGL', 'Epson', 'L1300', '192.168.10.50', 'Produksi', 'perlu_perhatian'],
            ['NGL-MTK-001', 'Router Utama Ngagel', 'MTK', 'NGL', 'MikroTik', 'RB4011', '192.168.10.1', null, 'baik'],
            ['NGL-NVR-001', 'NVR CCTV 16 Channel', 'NVR', 'NGL', 'Hikvision', 'DS-7616', '192.168.10.80', null, 'baik'],
            ['RKT-PC-001', 'PC Desain 1', 'PC', 'RKT', 'Rakitan', 'Ryzen 7 / RTX 3060', '192.168.20.31', 'Dimas (Desain)', 'baik'],
            ['RKT-PC-002', 'PC Desain 2', 'PC', 'RKT', 'Rakitan', 'Core i5 / 16GB', '192.168.20.32', 'Sari (Desain)', 'rusak'],
            ['RKT-SW-001', 'Switch 24 Port', 'SW', 'RKT', 'TP-Link', 'TL-SG1024', null, null, 'baik'],
            ['MSI-LPT-001', 'Laptop Marketing', 'LPT', 'MSI', 'ASUS', 'Vivobook 14', null, 'Bayu (Marketing)', 'dalam_perbaikan'],
            ['SMK-AP-001', 'Access Point Lobby', 'AP', 'SMK', 'Ubiquiti', 'UniFi U6 Lite', '192.168.40.5', null, 'baik'],
            ['SMK-UPS-001', 'UPS Server', 'UPS', 'SMK', 'APC', 'BX1100', null, null, 'perlu_perhatian'],
        ];
        $made = [];
        foreach ($devices as [$code, $name, $c, $l, $brand, $model, $ip, $user, $cond]) {
            $made[$code] = Device::create([
                'asset_code' => $code, 'name' => $name, 'category_id' => $cat[$c], 'location_id' => $loc[$l],
                'brand' => $brand, 'model' => $model, 'ip_address' => $ip, 'assigned_to' => $user,
                'condition' => $cond, 'status' => 'aktif', 'purchase_date' => now()->subMonths(rand(3, 36))->toDateString(),
            ]);
            if ($ip) {
                IpAddress::create(['location_id' => $loc[$l], 'device_id' => $made[$code]->id, 'ip_address' => $ip,
                    'subnet' => '255.255.255.0', 'type' => 'static', 'hostname' => strtolower($code), 'description' => $name]);
            }
        }

        $issues = [
            ['Printer A3 hasil cetak bergaris', 'printer', 'NGL', 'NGL-PRN-001', 'tinggi', 'in_progress', 'Head kotor, sudah head cleaning 2x.'],
            ['PC Desain 2 tidak mau menyala', 'hardware', 'RKT', 'RKT-PC-002', 'kritis', 'pending', 'Diduga PSU rusak, menunggu part.'],
            ['Internet Rungkut putus-putus', 'jaringan', 'RKT', null, 'sedang', 'resolved', 'Kabel LAN ke modem diganti.'],
            ['Lupa password email kantor', 'akun', 'MSI', null, 'rendah', 'closed', 'Reset password via admin panel.'],
            ['CCTV kamera 3 blank', 'cctv', 'NGL', 'NGL-NVR-001', 'sedang', 'open', null],
        ];
        foreach ($issues as $i => [$title, $c, $l, $dev, $prio, $status, $sol]) {
            Issue::createWithCode([
                'reported_at' => now()->subDays(10 - $i * 2)->toDateString(), 'location_id' => $loc[$l],
                'device_id' => $dev ? $made[$dev]->id : null, 'category' => $c, 'reporter' => 'Karyawan '.$l,
                'title' => $title, 'problem' => $title.'.', 'solution' => $sol, 'priority' => $prio, 'status' => $status,
                'handled_by' => $staff->id, 'resolved_at' => in_array($status, ['resolved', 'closed']) ? now()->subDays(1) : null,
            ]);
        }

        Maintenance::create(['title' => 'Bersihkan PC & cek suhu', 'type' => 'preventif', 'location_id' => $loc['RKT'],
            'device_id' => $made['RKT-PC-001']->id, 'scheduled_date' => now()->addDays(3)->toDateString(), 'status' => 'dijadwalkan', 'technician_id' => $staff->id]);
        Maintenance::create(['title' => 'Cek baterai UPS', 'type' => 'inspeksi', 'location_id' => $loc['SMK'],
            'device_id' => $made['SMK-UPS-001']->id, 'scheduled_date' => now()->subDays(2)->toDateString(), 'status' => 'dijadwalkan', 'technician_id' => $staff->id]);

        Activity::create(['date' => now()->toDateString(), 'user_id' => $staff->id, 'location_id' => $loc['NGL'], 'category' => 'troubleshooting',
            'title' => 'Head cleaning printer A3', 'status' => 'berlanjut']);
        Activity::create(['date' => now()->subDay()->toDateString(), 'user_id' => $staff->id, 'location_id' => $loc['RKT'], 'category' => 'konfigurasi',
            'title' => 'Ganti kabel LAN modem Rungkut', 'status' => 'selesai']);

        if (\App\Services\VaultCipher::isConfigured()) {
            $v = new VaultEntry(['name' => 'Router Utama Ngagel (contoh)', 'category' => 'mikrotik', 'location_id' => $loc['NGL'],
                'username' => 'admin', 'access_url' => 'http://192.168.10.1', 'access_level' => 'staff', 'notes' => 'Data fiktif untuk demo.']);
            $v->setSecret('contoh-Password-123');
            $v->save();
        }

        auth()->logout();
    }

    private function user(string $name, string $email, string $role): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $name, 'password' => self::PASSWORD, 'role' => $role, 'is_active' => true, 'must_change_password' => false,
        ]);
    }
}
