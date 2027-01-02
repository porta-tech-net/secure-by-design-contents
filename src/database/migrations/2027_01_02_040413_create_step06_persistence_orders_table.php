<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'step06_persistence_orders',
            function (Blueprint $table) {
                $table->id();

                $table->unsignedInteger('total');

                $table->string('status', 20);

                $table->string('payment_id')
                    ->nullable();

                $table->string('cancellation_reason')
                    ->nullable();

                $table->timestamps();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'step06_persistence_orders'
        );
    }
};