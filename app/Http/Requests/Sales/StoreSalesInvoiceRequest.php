<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalesInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        return $this->input('channel') === 'pos'
            ? $user->can('sales.pos')
            : $user->can('sales.create');
    }

    public function rules(): array
    {
        return [
            'transaction_date' => 'required|date',
            'due_date' => 'nullable|date',
            'customer_id' => 'nullable|exists:customers,id',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'channel' => 'required|in:backoffice,pos',
            'tax_code' => 'nullable|string|max:50',
            'note' => 'nullable|string',
            'idempotency_key' => 'nullable|string|max:120',
            'salesperson_ids' => 'nullable|array|max:4',
            'salesperson_ids.*' => 'exists:salespeople,id|distinct',
            'points_redeem' => 'nullable|numeric|min:0',
            'use_customer_credit' => 'nullable|boolean',
            'payments' => 'nullable|array',
            'payments.*.method' => 'required_with:payments|in:cash,bank_transfer,card,e_money,other',
            'payments.*.bank_id' => 'nullable|exists:banks,id',
            'payments.*.amount' => 'required_with:payments|numeric|min:0',
            'payments.*.reference' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.sales_order_item_id' => 'nullable|exists:sales_order_items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.warehouse_id' => 'nullable|exists:warehouses,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.serial_numbers' => 'nullable|string',
        ];
    }
}
