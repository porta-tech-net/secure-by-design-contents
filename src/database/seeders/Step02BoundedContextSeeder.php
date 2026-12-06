<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\SecureByDesign\Step02\BoundedContext\CreditManagement\CreditAssessment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Step02BoundedContextSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $customers = [
            [
                'name' => 'Step02 Customer A',
                'email' => 'step02-customer-a@example.com',
                'annual_income' => 8000000,
                'late_payment_count' => 0,
                'credit_rating' => 95,
                'credit_assessed_at' => $now->copy()->subDays(10),
                'credit_expires_at' => $now->copy()->addDays(20),
            ],
            [
                'name' => 'Step02 Customer B',
                'email' => 'step02-customer-b@example.com',
                'annual_income' => 3000000,
                'late_payment_count' => 3,
                'credit_rating' => 60,
                'credit_assessed_at' => $now->copy()->subDays(10),
                'credit_expires_at' => $now->copy()->addDays(20),
            ],
            [
                'name' => 'Step02 Customer C',
                'email' => 'step02-customer-c@example.com',
                'annual_income' => null,
                'late_payment_count' => null,
                'credit_rating' => null,
                'credit_assessed_at' => null,
                'credit_expires_at' => null,
            ],
            [
                'name' => 'Step02 Customer D',
                'email' => 'step02-customer-d@example.com',
                'annual_income' => 8000000,
                'late_payment_count' => 0,
                'credit_rating' => 95,
                'credit_assessed_at' => $now->copy()->subDays(60),
                'credit_expires_at' => $now->copy()->subDays(30),
            ],
            [
                'name' => 'Step02 Customer E',
                'email' => 'step02-customer-e@example.com',
                'annual_income' => 6000000,
                'late_payment_count' => 1,
                'credit_rating' => 85,
                'credit_assessed_at' => $now->copy()->subDays(10),
                'credit_expires_at' => $now->copy()->addDays(20),
            ],
        ];

        foreach ($customers as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                ]
            );

            $customer = CreditAssessment::firstOrNew([
                'customer_id' => $user->id,
            ]);

            $customer->customer_id = $user->id;
            $customer->annual_income = $data['annual_income'];
            $customer->late_payment_count = $data['late_payment_count'];
            $customer->credit_rating = $data['credit_rating'];
            $customer->credit_assessed_at = $data['credit_assessed_at'];
            $customer->credit_expires_at = $data['credit_expires_at'];

            $customer->save();
        }
    }
}