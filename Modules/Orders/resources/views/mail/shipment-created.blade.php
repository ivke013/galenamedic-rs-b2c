<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('orders::mail.subject_shipment_created', ['number' => $shipment->number, 'order_number' => $shipment->order->order_number ?? ''], 'Shipment') }}</title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <p>{{ __('orders::mail.greeting', [], 'Hello') }},</p>
    <p>{{ __('orders::mail.intro_shipment_created', [], 'Your order has been shipped.') }}</p>
    <p><strong>{{ __('orders::mail.order_number', [], 'Order number') }}:</strong> {{ $shipment->order->order_number ?? '' }}</p>
    <p><strong>{{ __('orders::mail.shipment_number', [], 'Shipment number') }}:</strong> {{ $shipment->number }}</p>
    @if($shipment->carrier)
    <p><strong>{{ __('orders::mail.carrier', [], 'Carrier') }}:</strong> {{ $shipment->carrier }}</p>
    @endif
    @if($shipment->tracking_number)
    <p><strong>{{ __('orders::mail.tracking_number', [], 'Tracking number') }}:</strong> {{ $shipment->tracking_number }}</p>
    @endif
    <p>
        <a href="{{ url('/account/orders/' . ($shipment->order->order_number ?? '')) }}" style="display: inline-block; padding: 12px 24px; background: #0d9488; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">{{ __('orders::mail.view_order', [], 'View order') }}</a>
    </p>
    <p style="font-size: 12px; color: #666;">
        {{ __('orders::mail.footer', [], 'Thank you for shopping with us.') }}
    </p>
</body>
</html>
