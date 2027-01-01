<?php

namespace App\Http\Requests;

/** Potong sisa pembayaran ke faktur lain: hanya baris faktur, tanpa header. */
class PaymentAllocationRequest extends PaymentRequest
{
    public function rules(): array
    {
        return [
            ...$this->lineRules(),
            'lines.*.tglpelunasan' => ['required', ...array_slice($this->lineRules()['lines.*.tglpelunasan'], 1)],
        ];
    }
}
