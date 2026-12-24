<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 40)->default('social_media')->index();
            $table->string('platform', 100)->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('handle', 255)->nullable();
            $table->string('login_identifier', 255)->nullable();
            $table->text('password')->nullable();
            $table->text('ssh_key')->nullable();
            $table->text('recovery_codes')->nullable();
            $table->text('notes')->nullable();
            $table->text('plans')->nullable();
            $table->string('visibility', 30)->default('admins_only')->index();
            $table->string('status', 30)->default('active')->index();
            $table->string('billing_cycle', 30)->nullable();
            $table->decimal('cost_amount', 12, 2)->nullable();
            $table->string('cost_currency', 3)->default('USD');
            $table->date('expires_at')->nullable()->index();
            $table->date('remind_at')->nullable()->index();
            $table->unsignedSmallInteger('remind_days_before')->default(7);
            $table->string('reminder_note', 500)->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->boolean('is_pinned')->default(false)->index();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_accounts');
    }
};
