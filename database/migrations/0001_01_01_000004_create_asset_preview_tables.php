<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_categories', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->json('attribute_schema')->nullable(); $table->string('status')->default('active'); $table->timestamps(); $table->unique(['organization_id', 'name']);
        });
        Schema::create('asset_models', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('category_id')->constrained('asset_categories')->cascadeOnDelete(); $table->string('brand'); $table->string('name'); $table->timestamps(); $table->index(['category_id', 'brand']);
        });
        Schema::create('assets', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('category_id')->constrained('asset_categories')->restrictOnDelete(); $table->foreignId('model_id')->nullable()->constrained('asset_models')->nullOnDelete(); $table->string('asset_number')->unique(); $table->string('qr_code')->unique(); $table->string('name'); $table->string('serial_number')->nullable()->index(); $table->string('ownership')->default('client'); $table->string('status')->default('active'); $table->date('installed_at')->nullable(); $table->date('warranty_until')->nullable(); $table->json('attributes')->nullable(); $table->boolean('duplicate_serial_review')->default(false); $table->boolean('is_critical')->default(false); $table->boolean('amc_active')->default(false); $table->timestamps(); $table->softDeletes(); $table->index(['client_id', 'site_id', 'status']); $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets'); Schema::dropIfExists('asset_models'); Schema::dropIfExists('asset_categories');
    }
};
