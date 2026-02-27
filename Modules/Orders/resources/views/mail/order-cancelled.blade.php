<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('orders::mail.subject_cancelled', ['number' => $order->order_number], 'Order cancelled') }}</title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <p>{{ __('orders::mail.greeting', [], 'Hello') }},</p>
    <p>{{ __('orders::mail.intro_cancelled', [], 'Your order has been cancelled.') }}</p>
    <p><strong>{{ __('orders::mail.order_number', [], 'Order number') }}:</strong> {{ $order->order_number }}</p>
    @if($reason)
    <p><strong>{{ __('orders::mail.reason', [], 'Reason') }}:</strong> {{ $reason }}</p>
    @endif
    <p style="font-size: 12px; color: #666;">
        {{ __('orders::mail.footer', [], 'Thank you for shopping with us.') }}
    </p>
</body>
</html>
