<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('sync_receipts', function (Blueprint $table): void { $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('key', 128); $table->string('request_hash', 64); $table->unsignedSmallInteger('status'); $table->json('response'); $table->timestamps(); $table->unique(['organization_id', 'user_id', 'key']); }); } public function down(): void { Schema::dropIfExists('sync_receipts'); } };
