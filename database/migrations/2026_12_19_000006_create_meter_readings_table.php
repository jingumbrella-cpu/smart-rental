<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained('contracts')->nullOnDelete();
            $table->string('billing_month', 7); // YYYY-MM
            $table->date('reading_date');
            $table->decimal('prev_electricity', 10, 2)->default(0);
            $table->decimal('curr_electricity', 10, 2)->default(0);
            $table->decimal('electricity_usage', 10, 2)->default(0);
            $table->decimal('prev_water', 10, 2)->default(0);
            $table->decimal('curr_water', 10, 2)->default(0);
            $table->decimal('water_usage', 10, 2)->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'billing_month']);
            $table->index('billing_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
