<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('orders::mail.subject_credit_memo_refund', ['number' => $creditMemo->number, 'order_number' => $creditMemo->order->order_number ?? ''], 'Credit Memo – Refund') }}</title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <p>{{ __('orders::mail.greeting', [], 'Hello') }},</p>
    <p>{{ __('orders::mail.intro_credit_memo_refund', [], 'A refund has been issued for your order.') }}</p>
    <p><strong>{{ __('orders::mail.order_number', [], 'Order number') }}:</strong> {{ $creditMemo->order->order_number ?? '' }}</p>
    <p><strong>{{ __('orders::mail.credit_memo_number', [], 'Credit Memo number') }}:</strong> {{ $creditMemo->number }}</p>
    <p><strong>{{ __('orders::mail.amount', [], 'Amount') }}:</strong> {{ number_format($creditMemo->total / 100, 2) }} {{ $creditMemo->currency ?? $creditMemo->order->currency ?? 'RSD' }}</p>
    @if(!empty($commentHtml))
    <p style="margin-top: 16px; padding: 12px; background: #f3f4f6; border-left: 4px solid #0d9488; border-radius: 4px;">
        <strong>{{ __('orders::mail.message_from_store', [], 'Message from store') }}:</strong><br>
        {!! $commentHtml !!}
    </p>
    @endif
    <p>
        <a href="{{ url('/account/orders/' . ($creditMemo->order->order_number ?? '')) }}" style="display: inline-block; padding: 12px 24px; background: #0d9488; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">{{ __('orders::mail.view_order', [], 'View order') }}</a>
    </p>
    <p style="font-size: 12px; color: #666;">
        {{ __('orders::mail.footer', [], 'Thank you for shopping with us.') }}
    </p>
</body>
</html>
