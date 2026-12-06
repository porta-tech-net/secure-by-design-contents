<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\SharedCustomerModel;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'step02_shared_customers';

    protected $fillable = [
        'annual_income',
        'late_payment_count',
        'credit_rating',
        'credit_assessed_at',
        'credit_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'annual_income' => 'integer',
            'late_payment_count' => 'integer',
            'credit_rating' => 'integer',
            'credit_assessed_at' => 'datetime',
            'credit_expires_at' => 'datetime',
        ];
    }
}