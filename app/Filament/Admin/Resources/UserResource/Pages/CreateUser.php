<?php
namespace App\Filament\Admin\Resources\UserResource\Pages;
use App\Domain\Identity\Roles;
use App\Filament\Admin\Resources\UserResource;
use App\Models\Site;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        $role = $data['role'] ?? ''; if (! in_array($role, [...Roles::STAFF, ...Roles::CLIENT], true)) abort(422);
        if (in_array($role, Roles::STAFF, true)) $data['client_id'] = null; elseif (empty($data['client_id'])) abort(422);
        if (! empty($data['sites']) && $data['client_id'] && Site::whereIn('id', $data['sites'])->where('client_id', '!=', $data['client_id'])->exists()) abort(422);
        $data['organization_id'] = auth()->user()->organization_id; $user = User::create(collect($data)->except(['role', 'sites'])->all()); $user->assignRole($role); if (! empty($data['sites'])) $user->sites()->sync($data['sites']); return $user;
    }
}
