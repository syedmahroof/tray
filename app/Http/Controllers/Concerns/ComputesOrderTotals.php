<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Branch;
use App\Models\Order;

trait ComputesOrderTotals
{
    /**
     * @param  array<int, array{product_id?: int|null, description: string, hsn_code?: string|null, unit?: string|null, price_basis?: string|null, adjustment_percent?: numeric-string|float|null, quantity: numeric-string|float, unit_price: numeric-string|float, tax_percentage?: numeric-string|float|null}>  $items
     * @return array{rows: array<int, array<string, mixed>>, totals: array<string, float>}
     */
    protected function computeOrderTotals(array $items, float $discount, string $supplyType): array
    {
        // Validation moves lines missing a field (a typed-in line has no
        // product_id) to the end; sorting by their entered position undoes it.
        ksort($items);

        $lineAmount = fn (array $item): float => (float) $item['quantity'] * (float) $item['unit_price']
            * (1 + (float) ($item['adjustment_percent'] ?? 0) / 100);

        $subtotal = array_reduce(
            $items,
            fn (float $carry, array $item): float => $carry + $lineAmount($item),
            0.0,
        );

        $discount = min($discount, $subtotal);
        $rows = [];
        $totalTax = 0.0;

        foreach ($items as $item) {
            $base = $lineAmount($item);
            $allocatedDiscount = $subtotal > 0 ? $discount * ($base / $subtotal) : 0.0;
            $rate = (float) ($item['tax_percentage'] ?? 0);
            $taxAmount = round(max($base - $allocatedDiscount, 0) * $rate / 100, 2);
            $totalTax += $taxAmount;

            $rows[] = [
                'product_id' => $item['product_id'] ?? null,
                'description' => $item['description'],
                'hsn_code' => $item['hsn_code'] ?? null,
                'unit' => $item['unit'] ?? null,
                'price_basis' => $item['price_basis'] ?? null,
                'adjustment_percent' => $item['adjustment_percent'] ?? 0,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_percentage' => $rate,
                'tax_amount' => $taxAmount,
            ];
        }

        $totalTax = round($totalTax, 2);
        $cgst = $sgst = $igst = 0.0;

        if ($supplyType === 'inter') {
            $igst = $totalTax;
        } else {
            $cgst = round($totalTax / 2, 2);
            $sgst = round($totalTax - $cgst, 2);
        }

        return [
            'rows' => $rows,
            'totals' => [
                'subtotal' => round($subtotal, 2),
                'discount' => round($discount, 2),
                'tax_amount' => $totalTax,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => $igst,
                'total' => round($subtotal - $discount + $totalTax, 2),
            ],
        ];
    }

    /**
     * A purchase order raised by a branch with its own series takes the next
     * number in it; every other order is numbered company-wide.
     */
    protected function generateOrderNumber(Order $order): string
    {
        if ($order->type === 'purchase') {
            $branch = Branch::query()->whereKey($order->branch_id)->lockForUpdate()->first();

            if ($branch?->hasPurchaseOrderSeries()) {
                $next = max(1, $branch->purchase_order_next_number);

                while (Order::query()->withoutGlobalScopes()->where('number', $branch->purchaseOrderNumber($next))->exists()) {
                    $next++;
                }

                $branch->update(['purchase_order_next_number' => $next + 1]);

                return $branch->purchaseOrderNumber($next);
            }
        }

        $prefix = $order->type === 'sale' ? 'SO' : 'PO';

        return "{$prefix}-".now()->format('Y').'-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT);
    }
}
