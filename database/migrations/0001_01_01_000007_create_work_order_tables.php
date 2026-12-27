<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('service_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('request_number')->unique(); $table->string('subject'); $table->text('description'); $table->string('priority')->default('normal'); $table->string('status')->default('new'); $table->string('source_channel')->default('portal'); $table->timestamp('closed_at')->nullable(); $table->timestamps();
            $table->index(['client_id', 'site_id', 'status']);
        });
        Schema::create('work_orders', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete(); $table->foreignId('service_request_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('service_plan_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('schedule_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique(); $table->string('origin'); $table->string('source_channel'); $table->string('priority')->default('normal'); $table->string('status')->default('new'); $table->string('conflict_state')->default('none');
            $table->boolean('dispatch_hold')->default(false); $table->text('hold_reason')->nullable(); $table->text('description')->nullable(); $table->text('internal_notes')->nullable(); $table->date('due_date')->nullable(); $table->timestamp('scheduled_start')->nullable(); $table->timestamp('scheduled_end')->nullable();
            $table->timestamp('completed_at')->nullable(); $table->timestamp('verified_at')->nullable(); $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->string('billing_status')->default('not_applicable'); $table->timestamps();
            $table->index(['organization_id', 'status', 'due_date']); $table->index(['client_id', 'site_id', 'service_type_id', 'due_date']); $table->index(['origin', 'conflict_state']);
        });
        Schema::create('work_order_assets', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_id')->constrained()->cascadeOnDelete(); $table->foreignId('asset_id')->constrained()->cascadeOnDelete(); $table->foreignId('checklist_template_id')->nullable()->constrained()->nullOnDelete(); $table->string('result')->nullable(); $table->text('notes')->nullable(); $table->timestamps(); $table->unique(['work_order_id', 'asset_id']);
        });
        Schema::create('work_order_assignments', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_id')->constrained()->cascadeOnDelete(); $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete(); $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at'); $table->timestamp('starts_at')->nullable(); $table->timestamp('ends_at')->nullable(); $table->string('status')->default('active'); $table->timestamps(); $table->index(['technician_id', 'status', 'starts_at', 'ends_at']);
        });
        Schema::create('visits', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_id')->constrained()->cascadeOnDelete(); $table->timestamp('checked_in_at')->nullable(); $table->timestamp('checked_out_at')->nullable(); $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable(); $table->string('outcome')->nullable(); $table->string('signer_name')->nullable(); $table->text('notes')->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->index(['work_order_id', 'checked_in_at']);
        });
        Schema::create('visit_technician', function (Blueprint $table): void {
            $table->id(); $table->foreignId('visit_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->timestamps(); $table->unique(['visit_id', 'user_id']);
        });
        Schema::create('work_order_reasons', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_id')->constrained()->cascadeOnDelete(); $table->foreignId('reason_code_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete(); $table->string('type'); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('status_histories', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_id')->constrained()->cascadeOnDelete(); $table->string('from_status')->nullable(); $table->string('to_status'); $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('source'); $table->text('reason')->nullable(); $table->timestamp('changed_at'); $table->timestamps(); $table->index(['work_order_id', 'changed_at']);
        });
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->nullableMorphs('attachable'); $table->string('kind'); $table->string('disk')->default('evidence'); $table->string('path'); $table->string('original_name'); $table->string('mime'); $table->unsignedBigInteger('size'); $table->string('checksum', 64); $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('taken_at')->nullable(); $table->timestamp('processed_at')->nullable(); $table->timestamps(); $table->index(['organization_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments'); Schema::dropIfExists('status_histories'); Schema::dropIfExists('work_order_reasons'); Schema::dropIfExists('visit_technician'); Schema::dropIfExists('visits'); Schema::dropIfExists('work_order_assignments'); Schema::dropIfExists('work_order_assets'); Schema::dropIfExists('work_orders'); Schema::dropIfExists('service_requests');
    }
};
