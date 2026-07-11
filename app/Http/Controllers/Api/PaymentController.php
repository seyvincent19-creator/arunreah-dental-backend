<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->status === Invoice::CANCELLED) {
            return response()->json([
                'message' => 'Cannot record a payment against a cancelled invoice.',
            ], 422);
        }

        DB::transaction(function () use ($request, $invoice) {
            $invoice->payments()->create([
                ...$request->validated(),
                'received_by' => $request->user()->id,
            ]);

            $invoice->refreshStatus();
        });

        return response()->json([
            'message' => 'Payment recorded successfully.',
            'invoice' => new InvoiceResource($invoice->fresh(['patient', 'items', 'payments'])),
        ], 201);
    }

    public function destroy(Invoice $invoice, Payment $payment): JsonResponse
    {
        $this->authorize('delete', $invoice);

        if ($payment->invoice_id !== $invoice->id) {
            abort(404);
        }

        DB::transaction(function () use ($invoice, $payment) {
            $payment->delete();
            $invoice->refreshStatus();
        });

        return response()->json([
            'message' => 'Payment removed successfully.',
            'invoice' => new InvoiceResource($invoice->fresh(['patient', 'items', 'payments'])),
        ]);
    }
}
