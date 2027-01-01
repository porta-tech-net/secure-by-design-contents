<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('step05_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();

            $table->enum('status', [
                'pending',
                'paid',
                'shipped',
                'cancelled',
            ])->default('pending');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('step05_orders');
    }
};