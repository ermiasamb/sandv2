<?php

namespace App\Domain\Checklists;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\ChecklistAnswer;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAsset;
use Illuminate\Support\Facades\DB;

final class ChecklistService
{
    public function __construct(private RecordAudit $audit) {}

    public function answer(User $actor, WorkOrderAsset $workOrderAsset, int $itemId, mixed $value): ChecklistAnswer
    {
        ScopeGuard::staff($actor); $workOrder = $workOrderAsset->workOrder; ScopeGuard::site($actor, $workOrder->site);
        $item = ChecklistItem::findOrFail($itemId);
        if ($item->checklist_template_id !== $workOrderAsset->checklist_template_id) throw new DomainException('The checklist item does not belong to the captured version.', 409);
        if ($item->required && ($value === null || $value === '')) throw new DomainException('This checklist answer is required.');
        if ($item->input_type === 'boolean' && ! is_bool($value)) throw new DomainException('Expected a yes/no answer.');
        if ($item->input_type === 'number' && ! is_numeric($value)) throw new DomainException('Expected a numeric answer.');
        if ($item->input_type === 'text' && ! is_string($value)) throw new DomainException('Expected text.');
        $rules = $item->validation_rules ?? [];
        if (isset($rules['min']) && is_numeric($value) && $value < $rules['min']) throw new DomainException('Answer is below the allowed minimum.');
        if (isset($rules['max']) && is_numeric($value) && $value > $rules['max']) throw new DomainException('Answer is above the allowed maximum.');
        if (isset($rules['options']) && ! in_array($value, $rules['options'], true)) throw new DomainException('Select one of the configured options.');

        return DB::transaction(function () use ($actor, $workOrderAsset, $item, $value): ChecklistAnswer {
            $answer = ChecklistAnswer::updateOrCreate(['work_order_asset_id' => $workOrderAsset->id, 'checklist_item_id' => $item->id], ['checklist_template_id' => $item->checklist_template_id, 'value' => ['value' => $value], 'answered_by' => $actor->id, 'answered_at' => now()]);
            $this->audit->handle($actor, 'checklist.answered', 'admin_panel', $workOrderAsset->workOrder, null, ['item' => $item->uuid, 'value' => $value]);
            return $answer;
        });
    }

    public function assertComplete(WorkOrder $order): void
    {
        foreach ($order->workOrderAssets()->with(['asset', 'checklistTemplate.items', 'answers'])->get() as $asset) {
            if (! $asset->checklistTemplate) continue;
            foreach ($asset->checklistTemplate->items->where('required', true) as $item) {
                $answer = $asset->answers->firstWhere('checklist_item_id', $item->id);
                if (! $answer || ($answer->value['value'] ?? null) === null || ($answer->value['value'] ?? null) === '') throw new DomainException('Required checklist answers are missing for '.$asset->asset->asset_number.'.');
            }
        }
    }

    public function newVersion(User $actor, ChecklistTemplate $template): ChecklistTemplate
    {
        ScopeGuard::staff($actor, 'manage settings');
        return DB::transaction(function () use ($actor, $template): ChecklistTemplate {
            $template = ChecklistTemplate::whereKey($template->id)->lockForUpdate()->firstOrFail();
            $version = (int) ChecklistTemplate::where('organization_id', $template->organization_id)->where('family_key', $template->family_key)->max('version') + 1;
            $copy = $template->replicate(['uuid', 'locked_at']); $copy->version = $version; $copy->is_active = true; $copy->locked_at = null; $copy->save();
            foreach ($template->items as $item) { $itemCopy = $item->replicate(['uuid']); $itemCopy->checklist_template_id = $copy->id; $itemCopy->save(); }
            $template->update(['is_active' => false]);
            $this->audit->handle($actor, 'checklist.version_created', 'admin_panel', $copy, ['previous_version' => $template->version], ['version' => $version]);
            return $copy;
        });
    }
}
