# PanCode Laravel Admin User Profile

Reusable Laravel package for an admin user profile panel: overview, settings, activity log, security (password, 2FA, sessions), recovery.

## Requirements

- PHP 8.1+
- Laravel 10 or 11
- `spatie/laravel-activitylog`
- Your app must provide: User model, UserSession model (optional), SessionService (see below)

## Installation

```bash
composer require pancode/laravel-admin-userprofile
```

Or for local development, in your app's `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "./packages/pancode/laravel-admin-userprofile"
    }
  ],
  "require": {
    "pancode/laravel-admin-userprofile": "@dev"
  }
}
```

Publish config (optional, to override defaults):

```bash
php artisan vendor:publish --tag=userprofile-config
```

Publish JS assets (optional):

```bash
php artisan vendor:publish --tag=userprofile-js
```

## Configuration

Edit `config/userprofile.php` (or use defaults):

| Key | Description |
|-----|-------------|
| `models.user` | Your User model class (e.g. `App\Models\User`) |
| `models.user_session` | Your UserSession model (for sessions tab) |
| `services.session` | Class implementing `SessionServiceContract` (invalidateSessionById, maskIp) |
| `services.locale` | Optional. Class with `getAdminEnabledLanguages()` for language dropdown |
| `base_controller` | Base controller class (optional) |
| `password_changed_notification` | Notification class sent when password changes |
| `route_prefix` | URL prefix (e.g. `admin`) |
| `route_name_prefix` | Route name prefix (e.g. `admin.user-profile.`) |
| `login_route` | Route name for login (redirect after revoke all sessions) |
| `users_table` | Table name for unique email validation |
| `avatar_path` | Relative path under `public/` for avatars |

## Application requirements

1. **User model**  
   Must have (or equivalent): `first_name`, `last_name`, `email`, `backup_email`, `address`, `city`, `zip_code`, `country`, `contact_1`, `contact_2`, `website`, `jmbg`, `avatar`, `notify_on_login`, `notify_on_failed_login`, `notify_on_password_change`, `visibility_name`, `hide_email`, `analytics_cookies_consent`, `two_factor_confirmed_at`, `email_verified_at`.  
   Methods: `update()`, `getRawOriginal()`, `fresh()`, `hasVerifiedEmail()`, `sendEmailVerificationNotification()`, `getEmailForPasswordReset()`.  
   Accessors: `full_name`, `initials` (optional).

2. **SessionServiceContract**  
   Your session service must implement:

   ```php
   interface SessionServiceContract {
       public function invalidateSessionById(string $sessionId): void;
       public function maskIp(?string $ip): string;
   }
   ```

3. **UserSession model** (optional, for sessions tab)  
   Table with at least: `user_id`, `session_id`, `ip_address`, `device_info`, `last_activity`.  
   If you don't use it, the security tab will still work; sessions list will be empty.

4. **Activity log**  
   Uses `spatie/laravel-activitylog` with log name `userprofile`. Ensure the `activity_log` table exists.

5. **Routes**  
   Package registers routes under `web` + `auth` middleware with your `route_prefix` and `route_name_prefix`.  
   Example: `/admin/user-profile` → overview page.

## Routes (default names)

- `admin.user-profile.overview`
- `admin.user-profile.activity.data`
- `admin.user-profile.security-activity.data`
- `admin.user-profile.profile-details.update`
- `admin.user-profile.settings.update`
- `admin.user-profile.password.update`
- `admin.user-profile.sessions.revoke`
- `admin.user-profile.sessions.revoke-all`
- `admin.user-profile.two-factor.enable` / `disable`
- `admin.user-profile.email-verification.resend`
- `admin.user-profile.recovery.send-password-reset`
- `admin.user-profile.recovery.backup-email.update`
- … (see `routes/web.php`)

## Views

Views are under the `userprofile` namespace, e.g. `userprofile::overview`.  
You can Publish and override:

```bash
php artisan vendor:publish --tag=userprofile-views
```

(Add the tag in the provider if you want to publish views.)

## License

MIT
