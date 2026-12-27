<?php
namespace App\Filament\Admin\Resources\UserResource\Pages;
use App\Domain\Identity\Roles;
use App\Filament\Admin\Resources\UserResource;
use App\Models\Site;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;
    protected function mutateFormDataBeforeFill(array $data): array { $data['role'] = $this->getRecord()->roles()->value('name'); return $data; }
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $role = $data['role'] ?? ''; if (! in_array($role, [...Roles::STAFF, ...Roles::CLIENT], true)) abort(422);
        if (in_array($role, Roles::STAFF, true)) $data['client_id'] = null; elseif (empty($data['client_id'])) abort(422);
        if (! empty($data['sites']) && $data['client_id'] && Site::whereIn('id', $data['sites'])->where('client_id', '!=', $data['client_id'])->exists()) abort(422);
        $record->update(collect($data)->except(['role', 'sites'])->all()); $record->syncRoles([$role]); if (isset($data['sites'])) $record->sites()->sync($data['sites']); return $record;
    }
}
