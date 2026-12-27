<x-filament-panels::page>
    <div class="rounded border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
        <label class="text-sm">Work-order number <input class="ml-2 rounded border border-gray-300 p-2" wire:model.live.debounce.300ms="search" placeholder="WO-…"></label>
        <h2 class="mt-4 text-lg font-semibold">Live records</h2>
        <ul class="mt-2 text-sm">
            @forelse($this->getLive() as $order)
                <li class="border-t border-gray-200 p-2"><a class="text-primary-600" href="{{ \App\Filament\Admin\Resources\WorkOrderResource::getUrl('view', ['record' => $order]) }}">{{ $order->number }}</a> · {{ $order->status }}</li>
            @empty <li>No live records.</li> @endforelse
        </ul>
        <h2 class="mt-4 text-lg font-semibold">Archive index · read only</h2>
        <ul class="mt-2 text-sm">
            @forelse($this->getArchived() as $order)
                <li class="border-t border-gray-200 p-2"><button type="button" class="text-primary-600" wire:click="openArchive('{{ $order->work_order_uuid }}')">{{ $order->work_order_number }}</button> · {{ $order->service_date?->toDateString() }}</li>
            @empty <li>No archive records.</li> @endforelse
        </ul>
        @if($archive)
            <section class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700" aria-live="polite">
                <h3 class="font-semibold">{{ $archive['number'] }} · archived snapshot</h3>
                @foreach(collect($archive['payload']['attachments'] ?? [])->merge(collect($archive['payload']['visits'] ?? [])->flatMap(fn ($visit) => $visit['attachments'] ?? [])) as $file)
                    @if(isset($file['archive_path']))<a class="mt-2 block text-sm text-primary-600" href="{{ route('archive-evidence.show', [$archive['uuid'], $file['uuid']]) }}">Download archived {{ $file['original_name'] ?? 'evidence' }}</a>@endif
                @endforeach
                <pre class="mt-2 max-h-96 overflow-auto whitespace-pre-wrap break-words rounded border border-gray-200 p-3 text-xs dark:border-gray-700">{{ json_encode($archive['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </section>
        @endif
    </div>
</x-filament-panels::page>
