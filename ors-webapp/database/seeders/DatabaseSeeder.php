<?php

namespace Database\Seeders;

use App\Models\OrsChecklist;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        OrsChecklist::firstOrCreate(
            ['transaction_type' => 'Airline Replenishment for DepEd Personnel'],
            [
                'requirements' => [
                    'ORS (3 Copies)',
                    'Disbursement Voucher or Payroll (3 Original copies)',
                    'APR (3 Copies)',
                    'Screenshot of Sales Invoice',
                    'Billing',
                    'Memorandum',
                    'Statement of Account',
                    'RTU Form',
                    'Boarding Pass (Electronic/Physical/Certification when the boarding pass is lost)',
                    "Travel Authority (if there's no conforme)",
                ],
                'is_active' => true,
            ],
        );

        OrsChecklist::firstOrCreate(
            ['transaction_type' => 'Board and Lodging – Charge to Training'],
            [
                'requirements' => [
                    'ORS (3 Copies)',
                    'Disbursement Voucher or Payroll (3 Original copies)',
                    'Approved AR or ATC (1 Photocopy)',
                    'Budget Estimate (1 Photocopy)',
                    'Duly Signed Contract (1 Original Copy) – with availability of fund',
                    'ATP (1 Photocopy) with Complete procurement Documents',
                    'Official Receipt and Statement of Account (1 Original Copy)',
                    'Attendance Sheet (1 Original Copy)',
                ],
                'is_active' => true,
            ],
        );

        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'full_name' => 'Administrator',
                'email' => 'admin@example.com',
                'password' => Hash::make('admin26'),
                'approval_status' => 'approved',
                'is_admin' => true,
            ],
        );
    }
}
