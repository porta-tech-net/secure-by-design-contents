<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('step02_credit_assessments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedBigInteger('annual_income')
                ->nullable();

            $table->unsignedInteger('late_payment_count')
                ->nullable();

            $table->unsignedInteger('credit_rating')
                ->nullable();

            $table->timestamp('credit_assessed_at')
                ->nullable();

            $table->timestamp('credit_expires_at')
                ->nullable();

            $table->timestamps();
        });

        Schema::create('step02_bounded_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('product_name');

            $table->unsignedInteger('quantity');

            $table->string('payment_method');

            $table->string('order_type');

            $table->string('status')
                ->default('ordered');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('step02_bounded_orders');

        Schema::dropIfExists('step02_credit_assessments');
    }
};