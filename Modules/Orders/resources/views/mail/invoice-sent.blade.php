<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('orders::mail.subject_invoice_sent', ['number' => $invoice->number, 'order_number' => $invoice->order->order_number ?? ''], 'Invoice') }}</title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <p>{{ __('orders::mail.greeting', [], 'Hello') }},</p>
    <p>{{ __('orders::mail.intro_invoice_sent', [], 'Please find your invoice attached below.') }}</p>
    <p><strong>{{ __('orders::mail.invoice_number', [], 'Invoice number') }}:</strong> {{ $invoice->number }}</p>
    <p><strong>{{ __('orders::mail.order_number', [], 'Order number') }}:</strong> {{ $invoice->order->order_number ?? '' }}</p>
    @if($invoice->order && \Illuminate\Support\Facades\Route::has('account.orders.invoices.download'))
    <p>
        <a href="{{ route('account.orders.invoices.download', [$invoice->order->order_number, $invoice]) }}" style="display: inline-block; padding: 12px 24px; background: #0d9488; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">{{ __('orders::mail.download_invoice', [], 'Download invoice') }}</a>
    </p>
    @endif
    <p style="font-size: 12px; color: #666;">
        {{ __('orders::mail.footer', [], 'Thank you for shopping with us.') }}
    </p>
</body>
</html>
