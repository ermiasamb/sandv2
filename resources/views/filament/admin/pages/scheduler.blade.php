<x-filament-panels::page>
    <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
        <h2 class="text-lg font-semibold">Recent batches</h2>
        <p class="mt-1 text-sm text-gray-500">Preview is non-mutating. Generation records diagnostics and duplicate protection keys.</p>
        <div class="mt-4 overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="p-2">Batch</th><th class="p-2">Mode</th><th class="p-2">Status</th><th class="p-2">Counts</th></tr></thead><tbody>
        @forelse($this->getBatches() as $batch)<tr class="border-t border-gray-200 dark:border-gray-700"><td class="p-2">{{ $batch->batch_number }}</td><td class="p-2">{{ $batch->mode }}</td><td class="p-2">{{ $batch->status }}</td><td class="p-2">{{ collect($batch->counts)->filter()->map(fn ($value, $key) => "$key: $value")->implode(', ') ?: 'No items' }}</td></tr>@empty<tr><td colspan="4" class="p-2">No schedule batches yet.</td></tr>@endforelse
        </tbody></table></div>
    </div>
</x-filament-panels::page>
