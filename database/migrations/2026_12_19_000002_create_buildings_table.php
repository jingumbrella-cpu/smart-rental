<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('address')->nullable();
            $table->unsignedInteger('floors')->default(1);
            $table->decimal('default_electricity_rate', 10, 4)->default(0.2500);
            $table->decimal('default_water_rate', 10, 4)->default(0.6000);
            $table->enum('electricity_rate_type', ['flat', 'tiered'])->default('flat');
            $table->enum('water_rate_type', ['flat', 'tiered'])->default('flat');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
