<?php

namespace App\Providers;

use App\Domain\Identity\Roles;
use App\Http\Middleware\ConfigurePreviewUrls;
use App\Models\Asset;
use App\Models\Client;
use App\Models\Site;
use App\Models\User;
use App\Policies\AssetPolicy;
use App\Policies\ClientPolicy;
use App\Policies\SitePolicy;
use App\Policies\UserPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        // Livewire injects its script in RequestHandled, after middleware unwinds.
        $this->app->booted(function (): void {
            Event::listen(RequestHandled::class, function (RequestHandled $handled): void {
                $origin = $handled->request->attributes->get('_fsmp_preview_origin');
                if (is_string($origin)) {
                    app(ConfigurePreviewUrls::class)->useSameOriginUrls($handled->response, $origin);
                }
            });
        });

        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Site::class, SitePolicy::class);
        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        foreach ([\App\Models\AssetCategory::class, \App\Models\AssetModel::class, \App\Models\ClientArea::class, \App\Models\ServiceType::class, \App\Models\ReasonCode::class, \App\Models\ServicePlan::class, \App\Models\ChecklistTemplate::class, \App\Models\ChecklistItem::class, \App\Models\SlaRule::class, \App\Models\PriceRule::class] as $model) Gate::policy($model, \App\Policies\SetupPolicy::class);
        Gate::policy(\App\Models\AssetCategory::class, \App\Policies\AssetSetupPolicy::class);
        Gate::policy(\App\Models\AssetModel::class, \App\Policies\AssetSetupPolicy::class);
        Gate::policy(\App\Models\ClientArea::class, \App\Policies\ClientAreaPolicy::class);
        Gate::policy(\App\Models\ServicePlan::class, \App\Policies\ServicePlanPolicy::class);
        Gate::policy(\App\Models\PriceRule::class, \App\Policies\PriceRulePolicy::class);
        Gate::policy(\App\Models\ServiceRequest::class, \App\Policies\ServiceRequestPolicy::class);
        Gate::policy(\App\Models\WorkOrder::class, \App\Policies\WorkOrderPolicy::class);
        Gate::policy(\App\Models\Visit::class, \App\Policies\VisitPolicy::class);
        Gate::policy(\App\Models\WorkOrderConflict::class, \App\Policies\ConflictPolicy::class);
        Gate::policy(\App\Models\Invoice::class, \App\Policies\InvoicePolicy::class);
        Gate::policy(\App\Models\Attachment::class, \App\Policies\AttachmentPolicy::class);
        foreach ([\App\Models\AssetMovement::class, \App\Models\ScheduleBatch::class, \App\Models\ArchiveBatch::class, \App\Models\WorkOrderArchiveIndex::class, \App\Models\LegacyImport::class, \App\Models\LegacyRecord::class, \App\Models\ReportExport::class, \App\Models\AuditEvent::class, \App\Models\WorkOrderAssignment::class, \App\Models\Charge::class] as $model) Gate::policy($model, \App\Policies\ReadOnlyPolicy::class);

        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->is_active) {
                return false;
            }

            return $user->hasStaffAccess() && $user->hasRole(Roles::ADMIN) && in_array($ability, Roles::PERMISSIONS, true) ? true : null;
        });
    }
}
