# LowercasesEmail

Add this trait to any model people sign in with. It saves the `email` in lowercase, so the same address can't be registered twice in different cases on databases that compare text by case, such as PostgreSQL and SQLite.

## Usage

```php
use Redot\Traits\LowercasesEmail;

class User extends Authenticatable
{
    use LowercasesEmail;
}
```

Emails submitted with a request are already lowercased for you, so sign-in and `unique` validation match the saved value. See [Middleware](/foundation/middleware#lowercase-emails).

## What the trait gives you

- **`emailWasChanged()`** — whether the unsaved email is a different address, ignoring a change of case.

## Examples

### Asking to verify a new address

```php
$user->fill($request->only('name', 'email'));

if ($user->emailWasChanged()) {
    $user->email_verified_at = null;
}

$user->save();
```

## Notes

- **Existing accounts.** On PostgreSQL and SQLite, accounts saved in mixed case can't sign in until their emails are lowercased. See [Lowercase emails](/foundation/middleware#lowercase-emails).

## Related

- [Middleware](/foundation/middleware) — what happens to emails submitted with a request.
- [Auth](/packages/auth/overview) — the sign-in features that look users up by email.
