<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->with(['patient', 'items', 'payments'])
            ->when($request->filled('patient_id'), fn ($query) => $query->where('patient_id', $request->integer('patient_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('invoice_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('invoice_date', '<=', $request->string('date_to')))
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($q) use ($search) {
                        $q->where('full_name', 'like', "%{$search}%")
                            ->orWhere('patient_code', 'like', "%{$search}%");
                    });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return response()->json(InvoiceResource::collection($invoices)->response()->getData(true));
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = DB::transaction(function () use ($request) {
            $items = $request->validated('items');
            $subtotal = collect($items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
            $discount = $request->validated('discount_amount') ?? 0;

            $invoice = Invoice::create([
                'invoice_number' => Invoice::nextNumber(),
                'patient_id' => $request->validated('patient_id'),
                'created_by' => $request->user()->id,
                'invoice_date' => $request->validated('invoice_date'),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => max($subtotal - $discount, 0),
                'status' => Invoice::UNPAID,
                'note' => $request->validated('note'),
            ]);

            foreach ($items as $item) {
                $invoice->items()->create([
                    ...$item,
                    'amount' => $item['quantity'] * $item['unit_price'],
                ]);
            }

            return $invoice;
        });

        return response()->json([
            'message' => 'Invoice created successfully.',
            'invoice' => new InvoiceResource($invoice->fresh(['patient', 'items', 'payments'])),
        ], 201);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return response()->json([
            'invoice' => new InvoiceResource($invoice->load(['patient', 'items', 'payments.receivedBy', 'createdBy'])),
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        DB::transaction(function () use ($request, $invoice) {
            $discount = $request->validated('discount_amount') ?? $invoice->discount_amount;

            if ($request->has('items')) {
                $invoice->items()->delete();
                foreach ($request->validated('items') as $item) {
                    $invoice->items()->create([
                        ...$item,
                        'amount' => $item['quantity'] * $item['unit_price'],
                    ]);
                }
            }

            $subtotal = $invoice->items()->get()->sum(fn ($item) => $item->quantity * $item->unit_price);

            $invoice->update([
                'invoice_date' => $request->validated('invoice_date') ?? $invoice->invoice_date,
                'discount_amount' => $discount,
                'subtotal' => $subtotal,
                'total_amount' => max($subtotal - $discount, 0),
                'note' => $request->has('note') ? $request->validated('note') : $invoice->note,
            ]);
        });

        return response()->json([
            'message' => 'Invoice updated successfully.',
            'invoice' => new InvoiceResource($invoice->fresh(['patient', 'items', 'payments'])),
        ]);
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);

        if ($invoice->payments()->exists()) {
            return response()->json([
                'message' => 'Cannot delete an invoice that already has recorded payments.',
            ], 422);
        }

        $invoice->delete();

        return response()->json([
            'message' => 'Invoice deleted successfully.',
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $monthlyIncome = (float) DB::table('payments')
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $unpaidCount = Invoice::where('status', Invoice::UNPAID)->count();
        $partialCount = Invoice::where('status', Invoice::PARTIAL)->count();

        return response()->json([
            'monthly_income' => $monthlyIncome,
            'unpaid_count' => $unpaidCount,
            'partial_count' => $partialCount,
        ]);
    }
}
