<?php

namespace App\Domain\Billing;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\PriceRule;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BillingService
{
    public function __construct(private RecordAudit $audit) {}

    public function createCharges(WorkOrder $order, ?User $actor = null): Collection
    {
        if ($order->status !== 'verified') throw new DomainException('Charges are created only after verification.', 409);
        if ($order->charges()->exists()) return $order->charges()->get();
        $date = $order->verified_at?->toDateString() ?? now()->toDateString();
        $assets = $order->assets()->get();
        $rules = PriceRule::where('organization_id', $order->organization_id)->where('service_type_id', $order->service_type_id)->where('is_active', true)->where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $order->client_id))->where('valid_from', '<=', $date)->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date))->orderByRaw('client_id IS NULL')->orderByRaw('category_id IS NULL')->orderByDesc('valid_from')->get();
        $rule = $rules->first(fn (PriceRule $rule) => $rule->category_id === null || $assets->contains('category_id', $rule->category_id));
        if (! $rule) { $order->update(['billing_status' => 'pending']); return collect(); }

        return DB::transaction(function () use ($order, $actor, $rule, $assets): Collection {
            $quantity = match ($rule->basis) { 'per_asset' => max(1, $assets->count()), 'per_visit' => max(1, $order->visits()->count()), default => 1 };
            $unit = $this->scaled((string) $rule->price, 2); $taxRate = $this->scaled((string) $rule->tax_rate, 3);
            $subtotal = $unit * $quantity; $tax = (int) round($subtotal * $taxRate / 100000);
            $charge = Charge::create([
                'organization_id' => $order->organization_id, 'client_id' => $order->client_id, 'work_order_id' => $order->id, 'visit_id' => $order->visits()->latest('id')->value('id'), 'price_rule_id' => $rule->id,
                'description' => $order->serviceType->name.' — '.$order->number, 'quantity' => $quantity, 'unit_price' => $this->format($unit), 'tax_rate' => $rule->tax_rate, 'tax' => $this->format($tax), 'amount' => $this->format($subtotal + $tax), 'currency' => $rule->currency,
                'price_snapshot' => ['rule_uuid' => $rule->uuid, 'basis' => $rule->basis, 'price' => $rule->price, 'tax_rate' => $rule->tax_rate, 'currency' => $rule->currency, 'valid_from' => $rule->valid_from?->toDateString(), 'valid_to' => $rule->valid_to?->toDateString()], 'status' => 'pending',
            ]);
            $order->update(['billing_status' => 'charged']);
            $this->audit->handle($actor, 'charge.created', 'billing', $charge, null, $charge->getAttributes());
            return collect([$charge]);
        });
    }

    public function invoice(User $actor, int $clientId, array $chargeIds = []): Invoice
    {
        ScopeGuard::staff($actor, 'manage billing');
        return DB::transaction(function () use ($actor, $clientId, $chargeIds): Invoice {
            $query = Charge::where('organization_id', $actor->organization_id)->where('client_id', $clientId)->whereNull('invoice_id')->where('status', 'pending')->lockForUpdate();
            if ($chargeIds) $query->whereIn('id', $chargeIds);
            $charges = $query->get();
            if ($charges->isEmpty()) throw new DomainException('No uninvoiced charges were found.');
            if ($charges->pluck('currency')->unique()->count() !== 1) throw new DomainException('An invoice cannot mix currencies.');
            $subtotal = $charges->sum(fn (Charge $c) => $this->scaled((string) $c->unit_price, 2) * (int) $c->quantity); $tax = $charges->sum(fn (Charge $c) => $this->scaled((string) $c->tax, 2));
            $invoice = Invoice::create(['organization_id' => $actor->organization_id, 'client_id' => $clientId, 'number' => 'INV-'.date('Y').'-'.strtoupper(substr((string) Str::uuid(), 0, 8)), 'subtotal' => $this->format($subtotal), 'tax' => $this->format($tax), 'total' => $this->format($subtotal + $tax), 'currency' => $charges->first()->currency, 'status' => 'draft', 'created_by' => $actor->id]);
            foreach ($charges as $charge) $charge->update(['invoice_id' => $invoice->id, 'status' => 'invoiced']);
            $this->audit->handle($actor, 'invoice.created', 'admin_panel', $invoice, null, $invoice->getAttributes());
            return $invoice;
        });
    }

    public function finalize(User $actor, Invoice $invoice, string $status): Invoice
    {
        ScopeGuard::staff($actor, 'manage billing');
        if ($invoice->organization_id !== $actor->organization_id) throw new DomainException('The invoice belongs to another organization.', 403);
        if (! in_array($status, ['issued', 'paid', 'void'], true)) throw new DomainException('Invalid invoice status.');
        if ($invoice->status === 'void' || ($invoice->status === 'paid' && $status !== 'paid')) throw new DomainException('This invoice is already finalized.', 409);
        $before = $invoice->getAttributes(); $invoice->update(['status' => $status, 'issued_at' => $status === 'issued' ? now() : $invoice->issued_at, 'closed_at' => in_array($status, ['paid', 'void'], true) ? now() : null]);
        if ($status === 'paid') $invoice->charges()->update(['status' => 'paid']);
        if ($status === 'void') $invoice->charges()->update(['status' => 'void']);
        $this->audit->handle($actor, 'invoice.finalized', 'admin_panel', $invoice, $before, $invoice->getAttributes());
        return $invoice;
    }

    private function scaled(string $value, int $places): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, ''); return (int) $whole * (10 ** $places) + (int) str_pad(substr($fraction, 0, $places), $places, '0');
    }

    private function format(int $cents): string { return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT); }
}
