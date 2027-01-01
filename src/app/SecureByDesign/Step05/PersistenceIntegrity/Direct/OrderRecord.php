<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\PersistenceIntegrity\Direct;

use Illuminate\Database\Eloquent\Model;

final class OrderRecord extends Model
{
    protected $table = 'step05_orders';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'status',
    ];
}