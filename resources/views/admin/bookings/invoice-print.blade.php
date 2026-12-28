<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Copy — Invoice {{ $payment->invoice_number }} — WeddingSphere</title>
    <style>
        body { font-family: Inter, Arial, sans-serif; color: #2a1a1f; background: #faf5f3; margin: 0; padding: 32px 16px; }
        .sheet { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #e7d8d4; border-radius: 14px; padding: 32px; }
        .top { display: flex; justify-content: space-between; gap: 16px; border-bottom: 1px solid #e7d8d4; padding-bottom: 18px; }
        h1 { font-family: Georgia, serif; color: #5c132e; margin: 0; font-size: 26px; }
        .eyebrow { font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #7a5a14; margin-bottom: 4px; }
        .muted { color: #7a656b; font-size: 12px; }
        .mono { font-family: Consolas, monospace; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #f1e4e1; }
        th { text-transform: uppercase; font-size: 10px; letter-spacing: .06em; color: #7a656b; }
        .right { text-align: right; }
        .notice { margin-top: 22px; background: #fdf1d6; color: #7a5a14; padding: 12px 14px; border-radius: 8px; font-size: 11.5px; line-height: 1.5; }
        .actions { max-width: 780px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 10px; }
        .btn { background: #5c132e; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 12px; }
        .btn-light { background: #efe5e3; color: #2a1a1f; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <a class="btn btn-light" href="{{ route('admin.bookings.show', $booking) }}">Back to Booking Dossier</a>
        <button class="btn" onclick="window.print()">Print Invoice</button>
    </div>
    <div class="sheet">
        <div class="top">
            <div>
                <div class="eyebrow">Admin Oversight Copy</div>
                <h1>WeddingSphere Invoice</h1>
                <p class="muted">Booking Deposit Receipt &amp; Summary</p>
            </div>
            <div class="right">
                <div class="mono" style="font-weight:700;color:#5c132e;">{{ $payment->invoice_number }}</div>
                <div class="muted mono">Txn: {{ $payment->transaction_reference }}</div>
                <div class="muted">Recorded: {{ $payment->paid_at?->format('M j, Y g:i A') ?? '—' }}</div>
            </div>
        </div>

        <table style="margin-top:16px;">
            <tr>
                <td style="border:0;padding-left:0;">
                    <div class="muted">Billed To</div>
                    <strong>{{ $payment->payer_name }}</strong><br>
                    <span class="muted">{{ $payment->payer_email }} &bull; {{ $payment->payer_phone }}</span>
                </td>
                <td style="border:0;padding-right:0;" class="right">
                    <div class="muted">Vendor</div>
                    <strong>{{ $booking->vendor_name_snapshot }}</strong><br>
                    <span class="muted">{{ $booking->vendor_category_snapshot }}</span>
                </td>
            </tr>
        </table>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="right">Amount ({{ $payment->currency }})</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $booking->package_name_snapshot }}</strong><br>
                        <span class="muted">Booking {{ $booking->reference_code }} &bull; Event Date: {{ $booking->event_date?->format('M j, Y') ?? 'TBD' }} &bull; {{ $booking->venue_name }}</span>
                    </td>
                    <td class="right">{{ number_format((float) $booking->package_price_snapshot, 2) }}</td>
                </tr>
                @foreach (($booking->addons ?? []) as $addon)
                    <tr>
                        <td>Add-on: {{ $addon['name'] ?? ($addon['key'] ?? '') }}</td>
                        <td class="right">{{ number_format((float) ($addon['price'] ?? 0), 2) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="right"><strong>Total Booking Amount</strong></td>
                    <td class="right"><strong>{{ number_format((float) $booking->total_amount, 2) }}</strong></td>
                </tr>
                <tr>
                    <td class="right" style="color:#1f5a2c;"><strong>Deposit Recorded (20% &bull; {{ $payment->methodLabel() }})</strong></td>
                    <td class="right" style="color:#1f5a2c;"><strong>{{ number_format((float) $payment->amount, 2) }}</strong></td>
                </tr>
                <tr>
                    <td class="right"><strong>Remaining Balance (80%)</strong></td>
                    <td class="right"><strong>{{ number_format((float) $booking->balance_amount, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>

        <div class="notice">
            <strong>Core workflow record:</strong> This payment is recorded locally as part of the core booking workflow ({{ $payment->statusLabel() }}). It is <strong>not</strong> a verified payment gateway charge, and automated escrow holding or payout release is not active.
        </div>
    </div>
</body>
</html>
