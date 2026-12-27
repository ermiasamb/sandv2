<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkOrder;

class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        if (! $user->hasStaffAccess() || $attachment->organization_id !== $user->organization_id) return false;
        $owner = $attachment->attachable;
        $order = $owner instanceof Visit ? $owner->workOrder : ($owner instanceof WorkOrder ? $owner : null);
        return $order && WorkOrder::whereKey($order->id)->visibleTo($user)->exists();
    }
    public function create(User $user): bool { return $user->hasStaffAccess(); }
}
