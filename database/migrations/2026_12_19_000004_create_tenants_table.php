<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('national_id', 50)->nullable();
            $table->string('emergency_contact', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('telegram_chat_id', 50)->nullable()->unique();
            $table->string('telegram_username', 100)->nullable();
            $table->string('link_token', 64)->nullable()->unique();
            $table->timestamp('telegram_linked_at')->nullable();
            $table->timestamps();

            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
