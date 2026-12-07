# electric-web

Laravel 12 + Livewire 3 application, using MySQL, Vite and Tailwind CSS.

## Requirements

- PHP 8.2 or later (XAMPP works)
- Composer
- Node.js and npm
- MySQL (the one in XAMPP works)

## First-time setup

Run all commands from the project folder.

### 1. Install dependencies

```powershell
composer install
npm install
```

### 2. Configure the environment

If you don't have a `.env` file yet (for example, on a fresh clone), create one and generate the app key:

```powershell
copy .env.example .env
php artisan key:generate
```

If `.env` already exists, skip these two commands. Generating a new key makes existing sessions and encrypted data unreadable.

Set the database settings in `.env` (`.env.example` defaults to SQLite, so change it):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=electricweb
DB_USERNAME=root
DB_PASSWORD=
```

Adjust the username and password to match your MySQL installation.

### 3. Create the database

Start MySQL (XAMPP control panel), then create a database named `electricweb`, for example in phpMyAdmin at http://localhost/phpmyadmin.

### 4. Create the tables and base data

```powershell
php artisan migrate --seed
php artisan storage:link
```

Seeding creates the roles, permissions, accounts and expense categories. It does **not** create any user.

### 5. Create a Super Admin

Open Tinker:

```powershell
php artisan tinker
```

Paste the following, using your own name, email and a strong password:

```php
$u = App\Models\User::create(['name' => 'Super Admin', 'email' => 'admin@example.com', 'password' => 'change-me-now', 'is_active' => true]);
$u->assignRole('Super Admin');
```

Type `exit` to leave. The password is hashed automatically, so enter it as plain text.

To make an existing user a Super Admin instead:

```php
App\Models\User::where('email', 'their@email.com')->firstOrFail()->assignRole('Super Admin');
```

A Super Admin bypasses all permission checks, so no individual permissions need to be granted.

## Running the project

Use two terminals:

```powershell
php artisan serve    # terminal 1
npm run dev          # terminal 2
```

Open http://127.0.0.1:8000 and log in.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| Page loads without styling | Keep `npm run dev` running. To run without it, delete `public/hot` (if present) and run `npm run build`. |
| `There is no role named 'Super Admin'` | Run `php artisan db:seed`. If the user was already created, use the "existing user" command above. |
| Duplicate entry for email | The user already exists. Use the "existing user" command above. |

### Avoid these Composer scripts

- `composer dev` runs `php artisan pail`, which needs the `pcntl` extension (not available on Windows). When it fails, the other processes are stopped too.
- `composer setup` generates a new `APP_KEY`, replacing the current one.
