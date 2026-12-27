# Laravel Action Pattern Example

A small Laravel API that shows the **action pattern**: each business operation lives in its own class, with one `handle` method. The example creates and updates a user together with a profile. Both are saved, or neither is.

It belongs to the article [Mastering Laravel Actions](https://dev.to/musamakhizr/mastering-laravel-actions-enhancing-code-consistency-and-efficiency-1g4j).

## Why use actions?

- **Thin controllers.** The controller takes the request and returns the answer. The work happens in the action.
- **One place for a rule.** An API, a web page and a console command can all call the same action.
- **Safe steps.** `DB::transaction` undoes everything when one step fails.
- **Building blocks.** One action can call another: `CreateUserAction` calls `CreateProfileAction`.

For a simple form that saves one row, an action adds a class and little else. It pays off when an operation has several steps or several callers.

## Where things are

```
app/
├── Actions/
│   ├── CreateUserAction.php       # Creates a user, then calls CreateProfileAction
│   ├── CreateProfileAction.php    # Creates the profile of a user
│   └── UpdateUserProfile.php      # Updates the user and the profile
├── Http/
│   ├── Controllers/UserController.php
│   └── Requests/
│       ├── CreateUserRequest.php  # Checks the input
│       └── UpdateUserRequest.php  # Checks the input, and that it is your own account
└── Models/
    ├── User.php
    └── Profile.php
routes/api.php
tests/Feature/
```

## Run it

You need PHP 8.2 or newer with the SQLite extension, and [Composer](https://getcomposer.org).

```bash
git clone https://github.com/musamakhizr/action_pattern.git
cd action_pattern
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

`migrate` asks if it may create the SQLite file. Answer yes. For MySQL, change the `DB_` lines in `.env` first.

## The API

| Request | What it does | Who may call it |
|---|---|---|
| `POST /api/users` | Creates a user with a profile | Everyone |
| `PUT /api/users/{id}` | Updates the user and, if it is sent, the profile | Only that user, with a token |
| `GET /api/user` | Shows the signed-in user | Every user with a token |

Send the header `Accept: application/json` with each request.

**Create a user**

```json
{
    "name": "Sara Example",
    "email": "sara@example.com",
    "password": "password123",
    "profile_data": {
        "bio": "Software developer",
        "location": "Lahore"
    }
}
```

The answer has status 201 and contains `user`, `profile` and `message`. Wrong input gets status 422 with the reason for each field.

**Update a user**

The example has no login page. Make a token for the first user like this:

```bash
php artisan tinker --execute="echo App\Models\User::first()->createToken('demo')->plainTextToken;"
```

Send it as `Authorization: Bearer <token>` with `name`, `email` and, if you want to change the profile, `profile_data`.

## Tests

```bash
php artisan test
```

The 18 tests use a database in memory, so they never touch your data. They check that:

- no user is left behind when the profile cannot be saved
- the name does not change when the profile update fails
- nobody can update another person's account or move a profile to someone else
- wrong input is refused, and the password is hashed and never returned

## Before real use

- `POST /api/users` is open to everyone. Add a rate limit and email confirmation.
- Add a login that hands out the tokens.

## License

MIT. You may use, change and share this code, also in paid products, as long as you keep the copyright notice. See [LICENSE](LICENSE).
