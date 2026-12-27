<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('checklist_items', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('checklist_template_id')->constrained()->cascadeOnDelete(); $table->json('label'); $table->string('input_type')->default('boolean'); $table->boolean('required')->default(true); $table->json('validation_rules')->nullable(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps(); $table->index(['checklist_template_id', 'sort_order']);
        });
        Schema::create('checklist_answers', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_asset_id')->constrained()->cascadeOnDelete(); $table->foreignId('checklist_item_id')->constrained()->cascadeOnDelete(); $table->foreignId('checklist_template_id')->constrained()->cascadeOnDelete(); $table->json('value')->nullable(); $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('answered_at'); $table->timestamps(); $table->unique(['work_order_asset_id', 'checklist_item_id']);
        });
        Schema::create('sla_rules', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('service_type_id')->nullable()->constrained()->nullOnDelete(); $table->string('priority')->default('normal'); $table->unsignedInteger('response_minutes'); $table->unsignedInteger('resolution_minutes'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index(['organization_id', 'priority']);
        });
        Schema::create('price_rules', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('service_type_id')->constrained()->restrictOnDelete(); $table->foreignId('category_id')->nullable()->constrained('asset_categories')->nullOnDelete(); $table->string('basis')->default('per_job'); $table->decimal('price', 14, 2); $table->char('currency', 3)->default('ETB'); $table->decimal('tax_rate', 6, 3)->default(0); $table->date('valid_from'); $table->date('valid_to')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index(['organization_id', 'service_type_id', 'valid_from']);
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->string('number')->unique(); $table->date('period_start')->nullable(); $table->date('period_end')->nullable(); $table->decimal('subtotal', 14, 2)->default(0); $table->decimal('tax', 14, 2)->default(0); $table->decimal('total', 14, 2)->default(0); $table->char('currency', 3)->default('ETB'); $table->string('status')->default('draft'); $table->timestamp('issued_at')->nullable(); $table->timestamp('closed_at')->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->index(['client_id', 'status']);
        });
        Schema::create('charges', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('work_order_id')->constrained()->cascadeOnDelete(); $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('price_rule_id')->nullable()->constrained()->nullOnDelete(); $table->string('description'); $table->decimal('quantity', 10, 2)->default(1); $table->decimal('unit_price', 14, 2); $table->decimal('tax_rate', 6, 3); $table->decimal('tax', 14, 2); $table->decimal('amount', 14, 2); $table->char('currency', 3); $table->json('price_snapshot'); $table->string('status')->default('pending'); $table->timestamps(); $table->index(['client_id', 'status']); $table->index(['work_order_id', 'status']);
        });
    }

    public function down(): void { Schema::dropIfExists('charges'); Schema::dropIfExists('invoices'); Schema::dropIfExists('price_rules'); Schema::dropIfExists('sla_rules'); Schema::dropIfExists('checklist_answers'); Schema::dropIfExists('checklist_items'); }
};
