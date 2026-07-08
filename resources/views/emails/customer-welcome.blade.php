<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('customer::customer.welcome_email_subject') }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f5f5f5; }
        .wrapper { max-width: 600px; margin: 0 auto; padding: 24px 16px; }
        .card { background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow: hidden; }
        .content { padding: 32px 28px; }
        h1 { font-size: 24px; font-weight: 700; color: #111; margin: 0 0 20px; }
        p { margin: 0 0 16px; font-size: 15px; }
        .highlight { background: #f0fdf4; border-left: 4px solid #0d9488; padding: 14px 16px; margin: 20px 0; border-radius: 0 8px 8px 0; }
        .highlight p { margin: 0 0 8px; }
        .highlight p:last-child { margin-bottom: 0; }
        .login-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px 20px; margin: 18px 0; }
        .login-box p { margin: 0 0 8px; font-size: 14px; }
        .login-box .label { font-weight: 600; color: #475569; }
        a { color: #0d9488; text-decoration: none; font-weight: 500; }
        a:hover { text-decoration: underline; }
        ul.benefits { margin: 12px 0 0; padding-left: 20px; }
        ul.benefits li { margin-bottom: 8px; font-size: 15px; }
        .signoff { margin-top: 28px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 15px; font-weight: 600; color: #111; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="content">
                <h1>{{ __('customer::customer.welcome_email_heading') }}</h1>
                <p>{{ __('customer::customer.welcome_email_intro', ['store' => $storeName]) }}</p>
                <p><strong>{{ $user->first_name ?? $user->name ?? '' }},</strong></p>

                <p>{{ __('customer::customer.welcome_email_login_intro') }}</p>
                <div class="login-box">
                    <p><span class="label">{{ __('customer::customer.welcome_email_email_label') }}</span> {{ $user->email }}</p>
                    <p>{{ __('customer::customer.welcome_email_password_hint') }}</p>
                    <p><a href="{{ route('password.request') }}">{{ __('customer::customer.welcome_email_forgot_link') }}</a></p>
                </div>

                <p>{{ __('customer::customer.welcome_email_benefits_title') }}</p>
                <ul class="benefits">
                    <li>{{ __('customer::customer.welcome_email_benefit_1') }}</li>
                    <li>{{ __('customer::customer.welcome_email_benefit_2') }}</li>
                    <li>{{ __('customer::customer.welcome_email_benefit_3') }}</li>
                    <li>{{ __('customer::customer.welcome_email_benefit_4') }}</li>
                </ul>

                <p class="signoff">{{ __('customer::customer.welcome_email_signoff', ['store' => $storeName]) }}</p>
            </div>
        </div>
    </div>
</body>
</html>
