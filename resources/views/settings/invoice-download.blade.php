<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }} - WeddingSphere</title>
    <style>
        body { font-family: Arial, sans-serif; color: #2a1a1f; max-width: 780px; margin: 40px auto; padding: 0 24px; line-height: 1.5; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #5c132e; padding-bottom: 16px; margin-bottom: 24px; }
        h1 { margin: 0; color: #5c132e; font-size: 24px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; background: #f3eae8; color: #5c132e; text-transform: uppercase; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 14px; }
        th, td { border-bottom: 1px solid #e5d8d5; padding: 10px 8px; text-align: left; }
        th:last-child, td:last-child { text-align: right; }
        .totals { margin-top: 16px; margin-left: auto; width: 280px; font-size: 14px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .grand { border-top: 2px solid #5c132e; margin-top: 6px; padding-top: 8px; font-weight: bold; font-size: 16px; }
        .note { margin-top: 28px; padding: 12px; background: #faf5f4; border-radius: 6px; font-size: 13px; color: #5d4a50; }
    </style>
</head>
<body>
    <div class="top">
        <div>
            <h1>WeddingSphere</h1>
            <div>Invoice <strong>{{ $invoice->number }}</strong></div>
        </div>
        <span class="badge">{{ $invoice->statusLabel() }}</span>
    </div>

    <div class="meta">
        <div>
            <strong>Billed To</strong><br>
            {{ $profile->billing_name ?: $user->name }}<br>
            @if ($profile->address){{ $profile->address }}<br>@endif
            @if ($profile->city){{ $profile->city }}<br>@endif
            {{ $profile->invoice_email ?: $user->email }}<br>
            @if ($profile->vat_number)
                VAT: {{ $profile->vat_number }} ({{ $profile->hasVerifiedVat() ? 'Verified' : 'Pending verification' }})
            @endif
        </div>
        <div style="text-align: right;">
            <strong>Issued:</strong> {{ $invoice->issued_at?->timezone('Asia/Colombo')->format('j M Y') ?? '—' }}<br>
            <strong>Due:</strong> {{ $invoice->due_at?->timezone('Asia/Colombo')->format('j M Y') ?? '—' }}<br>
            <strong>Currency:</strong> {{ $invoice->currency }}<br>
            <strong>Source:</strong> Local ledger
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>VAT</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $invoice->currency }} {{ number_format((float) $item->unit_price, 2) }}</td>
                    <td>{{ number_format((float) $item->vat_rate, 0) }}%</td>
                    <td>{{ $invoice->currency }} {{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</span></div>
        <div><span>VAT ({{ number_format((float) $invoice->vat_rate, 0) }}%)</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->vat_amount, 2) }}</span></div>
        <div class="grand"><span>Total</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</span></div>
    </div>

    @if ($profile->invoice_notes)
        <div class="note"><strong>Note:</strong> {{ $profile->invoice_notes }}</div>
    @endif

    <div class="note">
        Online payment gateway is not connected yet. This invoice is a local record created by WeddingSphere.
    </div>
</body>
</html>
