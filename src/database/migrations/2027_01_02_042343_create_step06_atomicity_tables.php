<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'step06_atomicity_stocks',
            function (Blueprint $table) {
                $table->id();

                $table->unsignedInteger('quantity');

                $table->timestamps();
            }
        );

        Schema::create(
            'step06_atomicity_orders',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('product_id')
                    ->constrained('step06_atomicity_stocks');

                $table->unsignedInteger('quantity');

                $table->timestamps();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'step06_atomicity_orders'
        );

        Schema::dropIfExists(
            'step06_atomicity_stocks'
        );
    }
};