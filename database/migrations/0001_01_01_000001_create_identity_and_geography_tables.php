<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->string('name'); $table->string('timezone')->default('Africa/Addis_Ababa'); $table->json('settings')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('clients', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->string('industry')->nullable(); $table->string('tin')->nullable(); $table->string('external_code')->nullable(); $table->string('status')->default('active'); $table->timestamps(); $table->index(['organization_id', 'status']);
        });
        Schema::create('client_areas', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('parent_id')->nullable()->constrained('client_areas')->nullOnDelete(); $table->unsignedTinyInteger('level')->default(1); $table->string('name'); $table->string('external_code')->nullable(); $table->timestamps(); $table->index(['client_id', 'parent_id']);
        });
        Schema::create('sites', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('client_id')->constrained()->cascadeOnDelete(); $table->foreignId('area_id')->nullable()->constrained('client_areas')->nullOnDelete(); $table->foreignId('parent_id')->nullable()->constrained('sites')->nullOnDelete(); $table->string('name'); $table->string('type')->default('outlet'); $table->string('channel')->nullable(); $table->string('external_code')->nullable(); $table->string('tin')->nullable(); $table->string('address')->nullable(); $table->string('region')->nullable(); $table->string('city')->nullable(); $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable(); $table->string('contact_name')->nullable(); $table->string('contact_phone')->nullable(); $table->string('status')->default('active'); $table->timestamps(); $table->index(['client_id', 'area_id', 'status']); $table->index(['organization_id', 'status']);
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->uuid('uuid')->unique(); $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete(); $table->string('name'); $table->string('email')->unique(); $table->timestamp('email_verified_at')->nullable(); $table->string('phone')->nullable(); $table->string('password'); $table->string('locale')->default('en'); $table->boolean('is_active')->default(true); $table->rememberToken(); $table->timestamps(); $table->index(['organization_id', 'client_id']);
        });
        Schema::create('site_user', function (Blueprint $table): void {
            $table->id(); $table->foreignId('site_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('responsibility')->default('outlet_contact'); $table->timestamps(); $table->unique(['site_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_user'); Schema::dropIfExists('users'); Schema::dropIfExists('sites'); Schema::dropIfExists('client_areas'); Schema::dropIfExists('clients'); Schema::dropIfExists('organizations');
    }
};
