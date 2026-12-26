<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->string('room_number', 30);
            $table->unsignedInteger('floor')->default(1);
            $table->string('room_type', 50)->default('Standard');
            $table->decimal('rent_price', 10, 2);
            $table->decimal('area_sqm', 8, 2)->nullable();
            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['building_id', 'room_number']);
            $table->index(['status', 'floor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
