@extends('layouts.app')
@section('title', 'New Sale Invoice')

@section('content')
<div class="card">
    <div class="card-header"><h3>New Sale Invoice</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('sales.store') }}" id="saleForm">
            @csrf
            <div class="grid-3">
                <x-select name="member_id" label="Buyer" :options="$members->pluck('name', 'id')" placeholder="Walk-in customer" />
                <x-field name="sale_date" label="Sale date" type="date" :value="now()->toDateString()" required />
                <x-select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')" placeholder="— None —" />
            </div>

            <h4>Items sold</h4>
            @if(!$itemGroups)
                <div class="alert alert-warning">There is nothing to sell yet. Add a product or a bird first.</div>
            @endif
            <table class="table" id="itemsTable">
                <thead><tr><th>Item</th><th>Quantity</th><th>Unit price (UGX)</th><th class="num">Total</th><th><span class="sr-only">Remove</span></th></tr></thead>
                <tbody></tbody>
                <tfoot><tr><td colspan="3">Invoice total</td><td class="num" id="grandTotal">UGX 0</td><td></td></tr></tfoot>
            </table>
            <button type="button" id="addRow" class="btn btn-sm btn-secondary"><i class="fa-solid fa-plus"></i> Add another item</button>

            <x-field name="notes" label="Notes" type="textarea" />

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Create Invoice</button>
                <a href="{{ route('sales.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>

<template id="itemRow">
    <tr>
        <td>
            <select data-field="item" class="form-control item-select" aria-label="Item" required>
                <option value="">Choose what was sold</option>
                @foreach($itemGroups as $group => $items)
                    <optgroup label="{{ $group }}">
                        @foreach($items as $item)
                            <option value="{{ $item['value'] }}" data-price="{{ $item['price'] }}" data-unit="{{ $item['unit'] }}">{{ $item['label'] }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </td>
        <td><div class="with-unit"><input type="number" data-field="quantity" class="form-control" value="1" min="0.01" step="0.01" aria-label="Quantity" required><span class="muted" data-unit-label></span></div></td>
        <td><input type="number" data-field="unit_price" class="form-control" min="0" step="0.01" aria-label="Unit price" required></td>
        <td class="num" data-line-total>UGX 0</td>
        <td><button type="button" class="btn btn-sm btn-danger remove-row" aria-label="Remove item">&times;</button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(function () {
    const table = document.getElementById('itemsTable');
    const body = table.querySelector('tbody');
    const template = document.getElementById('itemRow');
    const money = (n) => 'UGX ' + Math.round(n).toLocaleString('en-US');
    let index = 0;

    function field(row, name) { return row.querySelector('[data-field="' + name + '"]'); }

    function recalculate() {
        let total = 0;
        body.querySelectorAll('tr').forEach(function (row) {
            const line = (Number(field(row, 'quantity').value) || 0) * (Number(field(row, 'unit_price').value) || 0);
            row.querySelector('[data-line-total]').textContent = money(line);
            total += line;
        });
        document.getElementById('grandTotal').textContent = money(total);
        body.querySelectorAll('.remove-row').forEach(function (b) { b.disabled = body.children.length === 1; });
    }

    function itemChanged(row, fillPrice) {
        const option = field(row, 'item').selectedOptions[0];
        row.querySelector('[data-unit-label]').textContent = option?.dataset.unit || '';
        if (fillPrice) field(row, 'unit_price').value = Number(option?.dataset.price) > 0 ? option.dataset.price : '';
    }

    function addRow(values) {
        const row = template.content.firstElementChild.cloneNode(true);
        const i = index++;
        row.querySelectorAll('[data-field]').forEach(function (el) {
            el.name = 'items[' + i + '][' + el.dataset.field + ']';
            if (values && values[el.dataset.field] != null) el.value = values[el.dataset.field];
        });
        body.appendChild(row);
        itemChanged(row, !values || values.unit_price == null);
        recalculate();
    }

    document.getElementById('addRow').addEventListener('click', function () { addRow(); });
    table.addEventListener('click', function (e) {
        const button = e.target.closest('.remove-row');
        if (button) { button.closest('tr').remove(); recalculate(); }
    });
    table.addEventListener('change', function (e) {
        if (e.target.dataset.field === 'item') { itemChanged(e.target.closest('tr'), true); recalculate(); }
    });
    table.addEventListener('input', recalculate);

    // Put back what was typed if the form came back with an error.
    const previous = Object.values({{ Js::from(old('items', [])) }});
    const preselected = {{ Js::from($preselected) }};
    if (previous.length) previous.forEach(addRow);
    else addRow(preselected ? { item: preselected } : null);
})();
</script>
@endpush
