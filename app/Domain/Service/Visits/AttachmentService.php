<?php

namespace App\Domain\Service\Visits;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\Attachment;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class AttachmentService
{
    public function __construct(private RecordAudit $audit) {}

    public function store(User $actor, Visit|WorkOrder $owner, UploadedFile $file, string $kind): Attachment
    {
        ScopeGuard::staff($actor);
        $order = $owner instanceof Visit ? $owner->workOrder : $owner;
        ScopeGuard::site($actor, $order->site);
        if (! in_array($kind, ['before', 'after', 'signature', 'document'], true)) throw new DomainException('Unsupported evidence kind.');
        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true) || $file->getSize() > 10 * 1024 * 1024) throw new DomainException('Evidence must be JPEG, PNG, WebP or PDF and no larger than 10 MB.');
        $path = 'evidence/'.Str::uuid().'.'.$file->guessExtension();
        Storage::disk('evidence')->putFileAs(dirname($path), $file, basename($path));
        $attachment = Attachment::create(['organization_id' => $order->organization_id, 'attachable_type' => $owner::class, 'attachable_id' => $owner->id, 'kind' => $kind, 'disk' => 'evidence', 'path' => $path, 'original_name' => $file->getClientOriginalName(), 'mime' => $mime, 'size' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => $actor->id, 'taken_at' => now(), 'processed_at' => now()]);
        $this->audit->handle($actor, 'evidence.uploaded', 'admin_panel', $attachment, null, ['kind' => $kind, 'checksum' => $attachment->checksum]);
        return $attachment;
    }
}
