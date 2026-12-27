<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('schedule_batch_items', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('schedule_batch_id')->constrained()->cascadeOnDelete(); $table->foreignId('service_plan_id')->constrained()->cascadeOnDelete(); $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->date('due_date'); $table->string('generation_key', 128); $table->string('committed_key', 128)->nullable()->unique(); $table->string('result'); $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('matched_work_order_id')->nullable()->constrained('work_orders')->nullOnDelete(); $table->json('diagnostics')->nullable(); $table->timestamps(); $table->index(['schedule_batch_id', 'result']); $table->index(['generation_key']);
        });
        Schema::create('work_order_conflicts', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->string('type'); $table->string('status')->default('open'); $table->string('open_key', 128)->nullable()->unique();
            $table->foreignId('primary_work_order_id')->constrained('work_orders')->cascadeOnDelete(); $table->foreignId('secondary_work_order_id')->nullable()->constrained('work_orders')->nullOnDelete(); $table->foreignId('service_plan_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('schedule_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->json('details'); $table->timestamp('detected_at'); $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('resolved_at')->nullable(); $table->string('resolution')->nullable(); $table->text('reason')->nullable(); $table->timestamps(); $table->index(['organization_id', 'status', 'type']);
        });
        Schema::create('work_order_conflict_events', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('work_order_conflict_id')->constrained()->cascadeOnDelete(); $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('event'); $table->json('before')->nullable(); $table->json('after')->nullable(); $table->text('reason')->nullable(); $table->timestamp('occurred_at'); $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('work_order_conflict_events'); Schema::dropIfExists('work_order_conflicts'); Schema::dropIfExists('schedule_batch_items'); }
};
