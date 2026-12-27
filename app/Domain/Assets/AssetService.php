<?php

namespace App\Domain\Assets;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\AssetMovement;
use App\Models\Client;
use App\Models\Site;
use App\Models\User;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AssetService
{
    public function __construct(private RecordAudit $audit) {}

    public function save(User $actor, array $data, ?Asset $asset = null): Asset
    {
        ScopeGuard::staff($actor, 'manage assets');
        $client = Client::findOrFail($data['client_id']); ScopeGuard::client($actor, $client);
        if ($asset && array_key_exists('site_id', $data) && $asset->site_id !== ($data['site_id'] ? (int) $data['site_id'] : null)) throw new DomainException('Use the Move asset action to change an outlet and record a movement reason.', 422);
        $site = isset($data['site_id']) ? Site::findOrFail($data['site_id']) : null;
        if ($site) { ScopeGuard::site($actor, $site); if ($site->client_id !== $client->id) throw new DomainException('The outlet does not belong to the selected client.'); }
        $category = AssetCategory::findOrFail($data['category_id']);
        if ($category->organization_id !== $actor->organization_id) throw new DomainException('The category is outside your organization.', 403);
        if (! empty($data['model_id'])) {
            $model = AssetModel::findOrFail($data['model_id']);
            if ($model->category_id !== $category->id || $model->organization_id !== $actor->organization_id) throw new DomainException('The model does not belong to the selected category.');
        }

        return DB::transaction(function () use ($actor, $data, $asset, $client, $category): Asset {
            $before = $asset?->getAttributes();
            $data['organization_id'] = $actor->organization_id;
            $data['client_id'] = $client->id;
            $data['asset_number'] ??= 'AST-'.strtoupper(substr((string) Str::uuid(), 0, 8));
            $data['qr_code'] ??= 'QR-'.strtoupper((string) Str::uuid());
            $data['duplicate_serial_review'] = ! empty($data['serial_number']) && Asset::where('serial_number', $data['serial_number'])->when($asset, fn ($q) => $q->whereKeyNot($asset->id))->exists();
            $asset = $asset ? tap($asset)->update($data) : Asset::create($data);
            $this->audit->handle($actor, $before ? 'asset.updated' : 'asset.created', 'admin_panel', $asset, $before, $asset->getAttributes());
            return $asset;
        });
    }

    public function move(User $actor, Asset $asset, ?int $toSiteId, string $reason, ?int $workOrderId = null): AssetMovement
    {
        ScopeGuard::staff($actor, 'manage assets'); ScopeGuard::asset($actor, $asset);
        if (trim($reason) === '') throw new DomainException('A movement reason is required.');
        $site = $toSiteId ? Site::findOrFail($toSiteId) : null;
        if ($site && ($site->client_id !== $asset->client_id || $site->organization_id !== $asset->organization_id)) throw new DomainException('The destination outlet belongs to another client.');

        return DB::transaction(function () use ($actor, $asset, $site, $reason, $workOrderId): AssetMovement {
            $asset = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $from = $asset->site_id; $to = $site?->id;
            if ($from === $to) throw new DomainException('The asset is already at that outlet.');
            $movement = AssetMovement::create(['organization_id' => $asset->organization_id, 'asset_id' => $asset->id, 'from_site_id' => $from, 'to_site_id' => $to, 'work_order_id' => $workOrderId, 'actor_id' => $actor->id, 'moved_at' => now(), 'reason' => $reason]);
            $asset->update(['site_id' => $to]);
            $this->audit->handle($actor, 'asset.moved', 'admin_panel', $asset, ['site_id' => $from], ['site_id' => $to], $reason);
            return $movement;
        });
    }

    public function qrSvg(Asset $asset): string
    {
        return (string) (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => false, 'scale' => 6, 'svgAddXmlHeader' => false])))->render($asset->qr_code);
    }
}
