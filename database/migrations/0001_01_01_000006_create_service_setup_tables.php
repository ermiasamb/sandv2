<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_types', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('code'); $table->string('name'); $table->string('matching_group')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps();
            $table->unique(['organization_id', 'code']);
        });
        Schema::create('reason_codes', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_type_id')->nullable()->constrained()->nullOnDelete(); $table->string('type'); $table->string('label'); $table->boolean('is_active')->default(true); $table->timestamps();
            $table->index(['organization_id', 'type']);
        });
        Schema::create('service_plans', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete(); $table->string('name'); $table->unsignedSmallInteger('interval_count')->default(18); $table->string('interval_unit')->default('days');
            $table->date('next_due_date'); $table->unsignedSmallInteger('generation_lead_days')->nullable(); $table->unsignedSmallInteger('matching_window_days')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps();
            $table->index(['organization_id', 'is_active', 'next_due_date']); $table->index(['client_id', 'site_id']);
        });
        Schema::create('schedule_batches', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->string('batch_number')->unique();
            $table->string('mode'); $table->string('status')->default('running'); $table->date('window_start'); $table->date('window_end'); $table->string('generator_version')->default('1');
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable(); $table->timestamp('completed_at')->nullable(); $table->json('counts')->nullable(); $table->json('summary')->nullable(); $table->timestamps();
            $table->index(['organization_id', 'status']);
        });
        Schema::create('checklist_templates', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_type_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('category_id')->nullable()->constrained('asset_categories')->nullOnDelete(); $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('family_key'); $table->string('name'); $table->unsignedInteger('version')->default(1); $table->boolean('is_active')->default(true); $table->timestamp('locked_at')->nullable(); $table->timestamps();
            $table->unique(['organization_id', 'family_key', 'version']); $table->index(['service_type_id', 'category_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_templates'); Schema::dropIfExists('schedule_batches'); Schema::dropIfExists('service_plans'); Schema::dropIfExists('reason_codes'); Schema::dropIfExists('service_types');
    }
};
