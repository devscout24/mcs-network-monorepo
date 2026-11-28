<?php

namespace Database\Seeders;

use App\Models\Engineer;
use App\Models\EngineerSchedule;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAndEngineerSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin Accounts
        User::firstOrCreate(
            ['email' => 'admin@mcsnetwork.co.uk'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Password123!'),
                'phone' => '07700 900077',
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'superadmin@mcsnetwork.co.uk'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Password123!'),
                'phone' => '07700 900078',
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Seed sample engineers roster for local dev and automated test environments
        if (!app()->environment(['testing', 'local'])) {
            return;
        }

        // 2. Verified Engineers
        $engineersData = [
            [
                'name' => 'Tom Mitchell',
                'email' => 'tom@mcsnetwork.co.uk',
                'phone' => '07700 900100',
                'service_area' => 'Leeds & West Yorkshire',
                'service_radius_miles' => 35,
                'postcode' => 'LS1 2AB',
                'latitude' => 53.7997,
                'longitude' => -1.5491,
                'qualifications' => ['Gas Safe Registered', 'NCC Approved', 'DBS Enhanced Checked', '£2M Public Liability'],
                'bio' => "Gas Safe registered engineer covering Leeds and West Yorkshire, with 12 years' experience servicing motorhomes and caravans.",
                'insurance_expiry' => now()->addMonths(12),
                'acceptance_rate' => 99.00,
                'on_time_rate' => 98.50,
                'average_rating' => 4.98,
                'jobs_completed' => 168,
                'bank' => [
                    'account_holder' => 'Tom Mitchell',
                    'bank_name' => 'Barclays Bank',
                    'account_number' => '55667788',
                    'sort_code' => '20-04-15',
                ],
            ],
            [
                'name' => 'Dave Miller',
                'email' => 'dave@mcsnetwork.co.uk',
                'phone' => '07700 900101',
                'service_area' => 'Leeds & West Yorkshire',
                'service_radius_miles' => 35,
                'postcode' => 'LS1 1AA',
                'latitude' => 53.7997,
                'longitude' => -1.5491,
                'qualifications' => ['Gas Safe Registered', 'NCC Approved', 'DBS Enhanced Checked', '£2M Public Liability'],
                'insurance_expiry' => now()->addMonths(10),
                'acceptance_rate' => 98.50,
                'on_time_rate' => 99.00,
                'average_rating' => 4.95,
                'jobs_completed' => 142,
                'bank' => [
                    'account_holder' => 'Dave Miller',
                    'bank_name' => 'Barclays Bank',
                    'account_number' => '12345678',
                    'sort_code' => '20-04-15',
                ],
            ],
            [
                'name' => 'Sarah Jenkins',
                'email' => 'sarah@mcsnetwork.co.uk',
                'phone' => '07700 900102',
                'service_area' => 'Manchester & North West',
                'service_radius_miles' => 40,
                'postcode' => 'M1 1AE',
                'latitude' => 53.4808,
                'longitude' => -2.2426,
                'qualifications' => ['NCC Certified', 'DBS Enhanced Checked', 'City & Guilds Caravan Engineering', '£5M Public Liability'],
                'insurance_expiry' => now()->addMonths(8),
                'acceptance_rate' => 95.00,
                'on_time_rate' => 97.50,
                'average_rating' => 4.88,
                'jobs_completed' => 98,
                'bank' => [
                    'account_holder' => 'Sarah Jenkins',
                    'bank_name' => 'NatWest',
                    'account_number' => '87654321',
                    'sort_code' => '01-02-03',
                ],
            ],
            [
                'name' => 'Mark Robinson',
                'email' => 'mark@mcsnetwork.co.uk',
                'phone' => '07700 900103',
                'service_area' => 'Birmingham & West Midlands',
                'service_radius_miles' => 30,
                'postcode' => 'B1 1AA',
                'latitude' => 52.4862,
                'longitude' => -1.8904,
                'qualifications' => ['Gas Safe Registered', 'ACOPS Certified', '£2M Public Liability'],
                'insurance_expiry' => now()->addMonths(11),
                'acceptance_rate' => 100.00,
                'on_time_rate' => 96.00,
                'average_rating' => 4.92,
                'jobs_completed' => 64,
                'bank' => [
                    'account_holder' => 'Mark Robinson',
                    'bank_name' => 'HSBC UK',
                    'account_number' => '45678901',
                    'sort_code' => '40-11-18',
                ],
            ],
        ];

        foreach ($engineersData as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('Password123!'),
                    'phone' => $data['phone'],
                    'role' => 'engineer',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $engineer = Engineer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'slug' => \Illuminate\Support\Str::slug($data['name']),
                    'bio' => $data['bio'] ?? ($data['name'] . ' is a certified mobile leisure vehicle engineer covering ' . $data['service_area'] . '.'),
                    'service_area' => $data['service_area'],
                    'service_radius_miles' => $data['service_radius_miles'],
                    'postcode' => $data['postcode'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'qualifications' => $data['qualifications'],
                    'insurance_expiry' => $data['insurance_expiry'],
                    'is_available' => true,
                    'acceptance_rate' => $data['acceptance_rate'],
                    'on_time_rate' => $data['on_time_rate'],
                    'average_rating' => $data['average_rating'],
                    'jobs_completed' => $data['jobs_completed'],
                ]
            );

            // Default weekly schedule: Monday to Friday 08:00 - 17:00, Saturday 09:00 - 13:00, Sunday Off
            for ($day = 0; $day <= 6; $day++) {
                $isAvailable = $day >= 1 && $day <= 5;
                $startTime = '08:00';
                $endTime = '17:00';

                if ($day === 6) { // Saturday
                    $isAvailable = true;
                    $startTime = '09:00';
                    $endTime = '13:00';
                }

                EngineerSchedule::updateOrCreate(
                    [
                        'engineer_id' => $engineer->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'is_available' => $isAvailable,
                    ]
                );
            }

            // Payment method (encrypted)
            PaymentMethod::updateOrCreate(
                ['engineer_id' => $engineer->id, 'is_default' => true],
                [
                    'account_holder_name' => $data['bank']['account_holder'],
                    'bank_name' => $data['bank']['bank_name'],
                    'account_number' => $data['bank']['account_number'],
                    'sort_code' => $data['bank']['sort_code'],
                ]
            );
        }
    }
}
