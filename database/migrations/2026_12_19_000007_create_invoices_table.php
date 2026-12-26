<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();
            $table->foreignId('contract_id')->constrained('contracts')->restrictOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('meter_reading_id')->nullable()->constrained('meter_readings')->nullOnDelete();
            $table->string('billing_month', 7); // YYYY-MM
            $table->decimal('room_rent', 10, 2)->default(0);
            $table->decimal('electricity_cost', 10, 2)->default(0);
            $table->decimal('water_cost', 10, 2)->default(0);
            $table->decimal('extra_services', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->date('due_date');
            $table->enum('status', ['unpaid', 'partial', 'paid', 'overdue'])->default('unpaid');
            $table->string('pdf_path')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('queue_dispatch_ms')->nullable(); // For empirical evaluation
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['contract_id', 'billing_month']);
            $table->index(['status', 'due_date']);
            $table->index('billing_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
