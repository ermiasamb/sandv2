<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('legacy_records', function (Blueprint $table): void { $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete(); });
        DB::table('legacy_records')->get(['id', 'legacy_import_id'])->each(function ($record): void { $organization = DB::table('legacy_imports')->where('id', $record->legacy_import_id)->value('organization_id'); DB::table('legacy_records')->where('id', $record->id)->update(['organization_id' => $organization]); });
        Schema::table('legacy_records', function (Blueprint $table): void { $table->dropUnique(['source', 'legacy_id']); $table->unique(['organization_id', 'source', 'legacy_id']); });
    }
    public function down(): void
    {
        Schema::table('legacy_records', function (Blueprint $table): void { $table->dropUnique(['organization_id', 'source', 'legacy_id']); $table->unique(['source', 'legacy_id']); $table->dropConstrainedForeignId('organization_id'); });
    }
};
