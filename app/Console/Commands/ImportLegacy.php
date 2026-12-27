<?php
namespace App\Console\Commands;
use App\Domain\Legacy\LegacyImportService;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
class ImportLegacy extends Command
{
    protected $signature = 'legacy:import {file} {--actor=} {--dry-run} {--commit : Persist staged rows; without this option only a dry-run is performed}';
    protected $description = 'Stage a legacy CSV/JSON import; dry-run is the default.';
    public function handle(LegacyImportService $service): int
    {
        $path = $this->argument('file');
        if (! is_file($path)) { $this->error('File not found.'); return self::FAILURE; }
        $actor = User::where('email', $this->option('actor'))->first();
        if (! $actor) { $this->error('Provide an authorized --actor email.'); return self::FAILURE; }
        if ($this->option('dry-run') && $this->option('commit')) { $this->error('Choose either --dry-run or --commit.'); return self::FAILURE; }
        $file = new UploadedFile($path, basename($path), null, null, true);
        $import = $service->import($actor, $file, ! $this->option('commit'));
        $this->info(json_encode($import->only(['processed', 'imported', 'duplicates', 'exceptions', 'dry_run']), JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
