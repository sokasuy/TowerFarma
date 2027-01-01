<?php

namespace App\Http\Requests;

use App\Models\Bank;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Supplier;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    /** Batas faktur per pembayaran, supaya tidak terpotong diam-diam oleh max_input_vars PHP. */
    public const MAX_LINES = 100;

    /** Baris faktur yang tidak dicentang tidak mengirim nofaktur. */
    protected function prepareForValidation(): void
    {
        if (is_array($lines = $this->input('lines'))) {
            $this->merge(['lines' => array_filter($lines, fn (mixed $line): bool => is_array($line) && filled($line['nofaktur'] ?? null))]);
        }
    }

    /**
     * Sisa faktur dan tanggalnya diperiksa di SavePayment, di dalam antrean.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $payment = $this->route('payment');

        // Sesudah disimpan, tanggal, bank/kas, supplier, dan nominal tidak bisa diubah; yang diubah hanya fakturnya.
        $header = $payment instanceof Payment
            ? [
                'tglpembayaran' => ['required', Rule::in([$payment->tglpembayaran->toDateString()])],
                'registryidbank' => ['required', Rule::in([$payment->registryidbank])],
                'kodesupplier' => ['required', Rule::in([$payment->kodesupplier])],
                'nominalpembayaran' => ['bail', 'required', 'numeric', 'decimal:0,2', function (string $attribute, mixed $value, Closure $fail) use ($payment): void {
                    if (! BigDecimal::of((string) $value)->isEqualTo((string) $payment->nominalpembayaran)) {
                        $fail('Nominal dibayar tidak bisa diubah. Cancel pembayaran ini lalu input ulang.');
                    }
                }],
            ]
            : [
                'tglpembayaran' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Branch::today()],
                'registryidbank' => ['required', 'string', Rule::exists(Bank::class, 'registryidbank')],
                'kodesupplier' => ['required', 'string', Rule::exists(Supplier::class, 'kodesupplier')],
                'nominalpembayaran' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999999'],
            ];

        return [...$header, ...$this->lineRules()];
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function lineRules(): array
    {
        return [
            'lines' => ['required', 'array', 'max:'.self::MAX_LINES],
            // Faktur yang sama boleh punya lebih dari satu baris; jumlahnya dibatasi sisa faktur.
            'lines.*.nofaktur' => ['required', 'string', 'max:100'],
            'lines.*.nominal' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999999'],
            'lines.*.tglpelunasan' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Branch::today()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tglpembayaran' => 'tanggal pembayaran',
            'registryidbank' => 'bank / kas',
            'kodesupplier' => 'supplier',
            'lines.*.nofaktur' => 'no faktur',
            'lines.*.nominal' => 'nominal bayar',
            'lines.*.tglpelunasan' => 'tanggal pelunasan',
            'nominalpembayaran' => 'nominal dibayar',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Pilih minimal satu faktur.',
            'tglpembayaran.in' => 'Tanggal pembayaran tidak bisa diubah. Cancel pembayaran ini lalu input ulang.',
            'registryidbank.in' => 'Bank / kas tidak bisa diubah. Cancel pembayaran ini lalu input ulang.',
            'kodesupplier.in' => 'Supplier tidak bisa diubah. Cancel pembayaran ini lalu input ulang.',
            'tglpembayaran.before_or_equal' => 'Tanggal pembayaran tidak boleh melebihi hari ini.',
            'lines.*.tglpelunasan.before_or_equal' => 'Tanggal pelunasan tidak boleh melebihi hari ini.',
        ];
    }

    /**
     * @return array{tglpembayaran: string, registryidbank: string, kodesupplier: string, nominalpembayaran: int|float|string, userid: string}
     */
    public function headerData(): array
    {
        return [...$this->safe()->except('lines'), 'userid' => $this->user()->auditName()];
    }
}
