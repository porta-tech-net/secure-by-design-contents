<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Step01Seeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'name' => 'Customer A',
                'email' => 'customer-a@example.com',
                'orders' => [
                    [
                        'id' => 1001,
                        'product_name' => 'Keyboard',
                        'quantity' => 2,
                    ],
                    [
                        'id' => 1002,
                        'product_name' => 'Mouse',
                        'quantity' => 1,
                    ],
                ],
            ],
            [
                'name' => 'Customer B',
                'email' => 'customer-b@example.com',
                'orders' => [
                    [
                        'id' => 1003,
                        'product_name' => 'Monitor',
                        'quantity' => 1,
                    ],
                    [
                        'id' => 1004,
                        'product_name' => 'USB Cable',
                        'quantity' => 3,
                    ],
                ],
            ],
            [
                'name' => 'Customer C',
                'email' => 'customer-c@example.com',
                'orders' => [
                    [
                        'id' => 1005,
                        'product_name' => 'Web Camera',
                        'quantity' => 1,
                    ],
                    [
                        'id' => 1006,
                        'product_name' => 'Headset',
                        'quantity' => 2,
                    ],
                ],
            ],
        ];

        foreach ($customers as $data) {
            $customer = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                ]
            );

            foreach ($data['orders'] as $orderData) {
                $order = $customer->orders()
                    ->firstOrNew(['id' => $orderData['id']]);

                $order->id = $orderData['id'];
                $order->product_name = $orderData['product_name'];
                $order->quantity = $orderData['quantity'];
                $order->status = 'ordered';

                $order->save();
            }
        }
    }
}