<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('reviews::invitation.email_subject', ['product' => $invitation->product?->name ?? __('reviews::reviews.product')], 'Leave a review') }}</title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <p>{{ __('reviews::invitation.email_intro', [], 'Your order has been delivered. We would appreciate your feedback on the following product.') }}</p>
    <p><strong>{{ __('reviews::invitation.email_product', ['name' => $invitation->product?->name ?? __('reviews::reviews.product')], 'Product: :name') }}</strong></p>
    <p>
        <a href="{{ route('reviews.leave-from-invitation', ['token' => $plainToken]) }}" style="display: inline-block; padding: 12px 24px; background: #0d9488; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">{{ __('reviews::invitation.cta', [], 'Leave review') }}</a>
    </p>
    <p style="font-size: 12px; color: #666;">
        {{ __('reviews::invitation.fallback_text', [], 'If the button does not work, copy and paste this link into your browser:') }}<br>
        <span style="word-break: break-all;">{{ route('reviews.leave-from-invitation', ['token' => $plainToken]) }}</span>
    </p>
</body>
</html>
