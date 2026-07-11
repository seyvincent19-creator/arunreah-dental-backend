<?php

namespace App\Http\Requests\Payment;

use App\Models\Invoice;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordPayment', $this->route('invoice'));
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Invoice $invoice */
            $invoice = $this->route('invoice');
            $balanceDue = (float) $invoice->total_amount - $invoice->amountPaid();

            if ((float) $this->input('amount') > $balanceDue + 0.001) {
                $validator->errors()->add('amount', sprintf('Amount exceeds the remaining balance due (%.2f).', $balanceDue));
            }
        });
    }
}
