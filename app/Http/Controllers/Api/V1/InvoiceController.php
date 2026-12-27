<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\Request;
class InvoiceController
{
    public function index(Request $request) { abort_unless($request->user()->can('viewAny', Invoice::class), 403); return InvoiceResource::collection(Invoice::visibleTo($request->user())->latest()->paginate(25)); }
    public function show(Request $request, string $invoice) { $invoice = Invoice::visibleTo($request->user())->where('uuid', $invoice)->firstOrFail(); abort_unless($request->user()->can('view', $invoice), 403); return new InvoiceResource($invoice); }
}
