<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('archive_batches', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->string('batch_number')->unique(); $table->string('status')->default('running'); $table->date('cutoff_date'); $table->unsignedInteger('selected_count')->default(0); $table->unsignedInteger('copied_count')->default(0); $table->unsignedInteger('verified_count')->default(0); $table->unsignedInteger('failed_count')->default(0); $table->json('manifest')->nullable(); $table->timestamp('started_at')->nullable(); $table->timestamp('completed_at')->nullable(); $table->timestamps();
        });
        Schema::create('archive_records', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('archive_batch_id')->constrained()->cascadeOnDelete(); $table->unsignedBigInteger('work_order_id')->unique(); $table->uuid('work_order_uuid')->unique(); $table->json('payload'); $table->string('checksum', 64); $table->timestamp('verified_at')->nullable(); $table->timestamps();
        });
        Schema::create('work_order_archive_index', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete(); $table->uuid('work_order_uuid')->unique(); $table->string('work_order_number'); $table->date('service_date')->nullable(); $table->string('locator'); $table->timestamp('archived_at'); $table->timestamps(); $table->index(['organization_id', 'client_id', 'service_date']);
        });
        Schema::create('legacy_imports', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->string('source'); $table->string('filename'); $table->string('status')->default('running'); $table->boolean('dry_run')->default(true); $table->unsignedInteger('processed')->default(0); $table->unsignedInteger('imported')->default(0); $table->unsignedInteger('exceptions')->default(0); $table->unsignedInteger('duplicates')->default(0); $table->json('summary')->nullable(); $table->timestamps();
        });
        Schema::create('legacy_records', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('legacy_import_id')->constrained()->cascadeOnDelete(); $table->string('source'); $table->string('legacy_id'); $table->string('checksum', 64); $table->json('payload'); $table->string('status'); $table->string('target_type')->nullable(); $table->unsignedBigInteger('target_id')->nullable(); $table->string('exception_code')->nullable(); $table->text('message')->nullable(); $table->timestamps(); $table->unique(['source', 'legacy_id']); $table->index(['legacy_import_id', 'status']);
        });
        Schema::create('report_exports', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $table->string('type'); $table->string('status')->default('queued'); $table->string('path')->nullable(); $table->unsignedInteger('row_count')->default(0); $table->text('error')->nullable(); $table->timestamps(); $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void { Schema::dropIfExists('report_exports'); Schema::dropIfExists('legacy_records'); Schema::dropIfExists('legacy_imports'); Schema::dropIfExists('work_order_archive_index'); Schema::dropIfExists('archive_records'); Schema::dropIfExists('archive_batches'); }
};
