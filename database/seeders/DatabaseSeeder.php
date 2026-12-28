<?php

namespace Database\Seeders;

use App\Enums\PeriodType;
use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('SEED_ADMIN_EMAIL', 'admin@remasarridlo.local');
        $adminPassword = env('SEED_ADMIN_PASSWORD', 'RemasArRidlo2027!');

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'System Admin',
                'password' => Hash::make($adminPassword),
                'role' => UserRole::SystemAdmin,
                'is_active' => true,
            ]
        );

        // Tanggal start/end dikosongkan sementara sampai penetapan resmi Ramadan 1448 H
        Period::firstOrCreate(
            ['name' => 'Ramadan 1448 H / 2027'],
            [
                'type' => PeriodType::Ramadan,
                'start_date' => null,
                'end_date' => null,
                'is_active' => true,
                'settings' => [
                    'beras_per_jiwa_kg' => 2.5,
                    'uang_per_jiwa' => 45000,
                    'fidyah_per_hari' => 30000,
                ],
            ]
        );

        $defaultSettings = [
            [
                'key' => 'org_profile',
                'value' => [
                    'organization_name' => 'Remas Ar-Ridlo',
                    'mosque_name' => 'Masjid Ar-Ridlo',
                    'address' => '',
                    'whatsapp_committee' => '',
                ],
                'description' => 'Identitas dasar masjid & kontak panitia.',
            ],
            [
                'key' => 'letter_format',
                'value' => [
                    'template' => '{seq}/{type}/RM-AR/{month_roman}/{year}',
                    'reset_scope' => 'year',
                ],
                'description' => 'Format penomoran surat otomatis (bisa disesuaikan sekretaris).',
            ],
            [
                'key' => 'public_board',
                'value' => [
                    'enabled' => true,
                    'cache_ttl_seconds' => 20,
                ],
                'description' => 'Pengaturan papan rekap zakat publik & durasi cache.',
            ],
            [
                'key' => 'self_service',
                'value' => [
                    'zakat_enabled' => true,
                    'takjil_enabled' => true,
                ],
                'description' => 'Sakelar form pengajuan mandiri warga.',
            ],
        ];

        foreach ($defaultSettings as $setting) {
            AppSetting::firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'description' => $setting['description'],
                    'updated_by' => $admin->id,
                ]
            );
        }
    }
}