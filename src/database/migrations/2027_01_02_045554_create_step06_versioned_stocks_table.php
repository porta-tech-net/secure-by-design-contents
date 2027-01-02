<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'step06_versioned_stocks',
            function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('quantity');
                $table->string('status', 20);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'step06_versioned_stocks'
        );
    }
};