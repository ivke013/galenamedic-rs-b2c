<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('orders::mail.subject_confirmation', ['number' => $order->order_number], 'Order confirmation') }}</title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <p>{{ __('orders::mail.greeting', [], 'Hello') }},</p>
    <p>{{ __('orders::mail.intro_confirmation', [], 'Thank you for your order. Your order has been received.') }}</p>
    <p><strong>{{ __('orders::mail.order_number', [], 'Order number') }}:</strong> {{ $order->order_number }}</p>
    <p>
        <a href="{{ url('/account/orders/' . $order->order_number) }}" style="display: inline-block; padding: 12px 24px; background: #0d9488; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">{{ __('orders::mail.view_order', [], 'View order') }}</a>
    </p>
    <p style="font-size: 12px; color: #666;">
        {{ __('orders::mail.footer', [], 'Thank you for shopping with us.') }}
    </p>
</body>
</html>
