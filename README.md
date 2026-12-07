# BFI Finance Authentication

Laravel 13 and PHP 8.3+ application with Blade views and SQLite by default. Authentication uses Laravel's session guard, CSRF middleware, password hashing, validation, and request throttling.

## Run locally

1. Install PHP dependencies with `composer install`.
2. Copy `.env.example` to `.env`, then set a unique `APP_KEY` with `php artisan key:generate`.
3. Create `database/database.sqlite` if it is missing and run `php artisan migrate`.
4. Start the app with `php artisan serve` and visit `http://127.0.0.1:8000`.

Set `SESSION_SECURE_COOKIE=true` when serving the application over HTTPS in production. Set `APP_DEBUG=false` and configure a production database, session storage, and secrets before deployment.

## Authentication routes

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/` | Login form |
| POST | `/login` | Session login; 5 attempts per minute per IP |
| GET | `/register/vendor` | Public vendor registration form |
| POST | `/register/vendor` | Creates a vendor with pending status; 6 attempts per minute per IP |
| GET | `/dashboard` | Redirects to the signed-in user's role dashboard |
| GET | `/dashboard/{role}` | Role-checked dashboard |
| POST | `/logout` | Ends the session and rotates the CSRF token |

Vendor registration accepts no role or account-status assignment. The backend sets `role=vendor`, `status=pending`, and hashes the password. Staff accounts must be provisioned through a trusted administrative process with one of the supported roles: `support_staff`, `operational_staff`, `operation_manager`, `vendor`. Allowed statuses are `pending`, `active`, `inactive`, and `suspended`.

To prepare a local account for a role, use `php artisan tinker` and create it through the model (password assignment is hashed automatically):

```php
App\Models\User::create([
    'name' => 'Local Operator',
    'username' => 'localoperator',
    'email' => 'operator@example.test',
    'password' => 'ChangeMe12345',
    'role' => 'operational_staff',
    'status' => 'active',
]);
```

Replace `role` with a supported value to try each role. Pending vendor registrations become login-enabled after a trusted administrator changes the account status to `active`. This project has no procurement/order schema yet; vendor order ownership checks must be applied when those routes and tables are added.

## Verify

Run `php artisan test`. Feature coverage includes vendor-only registration, password hashing, duplicate and invalid input rejection, invalid credentials, inactive account rejection, role redirects and access denial, session protection, and logout.
