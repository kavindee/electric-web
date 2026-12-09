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

## Installable app (PWA)

The site can be installed on phones and computers as **Electro POS**. It is a web app, so it still needs an internet connection: sales and stock are always read live from the server.

- **Android (Chrome):** open the site, then choose **Install app** or **Add to Home screen** from the menu.
- **iPhone or iPad (Safari):** tap **Share**, then **Add to Home Screen**.
- **Desktop (Chrome or Edge):** click the install icon in the address bar.

It only installs over **HTTPS** (or on `localhost`).

| File | Purpose |
| --- | --- |
| `public/manifest.json` | App name, colours, start page and icons |
| `public/sw.js` | Service worker. It only shows the offline page when the network fails and never caches pages or data |
| `public/offline.html` | The "You're offline" page |
| `public/icons/` | Icon sizes (`icon-192`, `icon-512`, `maskable-512`, `apple-touch-icon`, `favicon-64`) |
| `resources/views/components/pwa-head.blade.php` | The tags and the service worker registration, included in both layouts |

To change the name or colours, edit `public/manifest.json` (and `apple-mobile-web-app-title` in `pwa-head.blade.php`). If you change `offline.html` or the icons, also change `CACHE_VERSION` in `public/sw.js`. Installed apps keep the old name and icon until they are uninstalled and installed again.

These are plain files and views, so deploying needs only `git pull` and `php artisan optimize` on the server. No new build is needed.

## Deploying to Hostinger (Premium plan or higher, with SSH)

The code is pulled from GitHub over SSH. `public/build` (compiled CSS and JavaScript) is not in Git, so it is built on your computer and copied to the server.

Replace these placeholders with your own values, and never write passwords in this file:

| Placeholder | Meaning |
| --- | --- |
| `PORT`, `USER`, `HOST` | SSH details from hPanel → Advanced → SSH Access (the port is usually 65002) |
| `DOMAIN` | The site's domain folder, for example `yourdomain.com` |
| `DB_NAME`, `DB_USER` | Database details from hPanel → Databases (Hostinger adds a prefix such as `u123456789_`) |

Two terminals are used. A prompt starting with `PS D:\...` is your computer; a prompt like `[u123456789@... ~]$` is the server. Commands are marked below.

### 1. Create the site (hPanel)

1. **+ Create site → PHP/HTML website.** Do not use WordPress, Web App, Upload files, Connect Git or Install an app.
2. Set **PHP to 8.2 or later** and make sure **SSL** is active.
3. **Databases:** create a MySQL database and save the full names and password.
4. **Advanced → SSH Access:** enable it and set the SSH password.
5. Check that the website's `public_html` folder holds only Hostinger's default page.

### 2. Connect to the server (your computer)

```powershell
ssh -p PORT USER@HOST
```

On the first connection, compare the fingerprint with the one shown on the SSH Access page, then type `yes`.

### 3. Give the server read access to GitHub (server)

Each GitHub repository needs its **own** deploy key. If another project on the same Hostinger account already uses a key, leave it alone and create a new one with a different file name.

```bash
mkdir -p ~/.ssh
ssh-keygen -t ed25519 -f ~/.ssh/electric_web_deploy -N ""
printf '\nHost github-electric\n  HostName github.com\n  User git\n  IdentityFile ~/.ssh/electric_web_deploy\n  IdentitiesOnly yes\n' >> ~/.ssh/config
chmod 600 ~/.ssh/config
cat ~/.ssh/electric_web_deploy.pub
```

Add the printed line on GitHub under **the repository → Settings → Deploy keys** (leave "Allow write access" unticked). Then test it:

```bash
ssh -T github-electric
```

You should see `Hi <owner>/electric-web! You've successfully authenticated`. The nickname `github-electric` exists only on the server, so this command fails on your own computer.

### 4. Download the project and install packages (server)

```bash
cd ~/domains/DOMAIN
git clone git@github-electric:kavindee/electric-web.git app
cd app
composer2 install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
nano .env
```

The project lives in `app`, next to `public_html`, so `.env` and the code are never served directly. In `.env` set:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=DB_NAME
DB_USERNAME=DB_USER
DB_PASSWORD="the database password"
```

Save with Ctrl+O, Enter, then exit with Ctrl+X. Check the connection:

```bash
php artisan migrate:status
```

`Migration table not found` means it connected to an empty database. `Access denied` means a wrong value in `.env`.

### 5. Create the tables (server)

```bash
php artisan migrate --seed --force
```

### 6. Create the Super Admin (server)

`php artisan tinker` does **not** work on Hostinger (it needs `shell_exec`, which is disabled). Use this instead, one step at a time. It keeps the password out of the command history:

```bash
read -p "Email: " ADMIN_EMAIL
read -s -p "Password: " ADMIN_PASSWORD; echo
```

```bash
ADMIN_EMAIL="$ADMIN_EMAIL" ADMIN_PASSWORD="$ADMIN_PASSWORD" php <<'EOF'
<?php
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$email = trim(getenv('ADMIN_EMAIL'));
$password = getenv('ADMIN_PASSWORD');
if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    exit("Not created: enter a valid email and a password of 8 or more characters.\n");
}
if (! Spatie\Permission\Models\Role::where('name', 'Super Admin')->exists()) {
    exit("Not created: roles are missing. Run: php artisan db:seed --force\n");
}
$user = App\Models\User::updateOrCreate(
    ['email' => $email],
    ['name' => 'Super Admin', 'password' => $password, 'is_active' => true]
);
$user->assignRole('Super Admin');
echo "Super Admin ready: {$user->email}\n";
EOF
```

```bash
unset ADMIN_EMAIL ADMIN_PASSWORD
```

Use your own email address, not a placeholder such as `admin@gmail.com`. If a password was ever typed directly into the terminal, clear the history with `history -c && history -w`.

### 7. Upload the compiled CSS and JavaScript (your computer)

```powershell
npm run build
scp -P PORT -r public/build USER@HOST:domains/DOMAIN/app/public/
```

Note the capital `-P` for `scp`.

### 8. Make the site live (server)

First check that the public folder holds only Hostinger's default page:

```bash
cd ~/domains/DOMAIN
ls -A public_html
ls app/public/build
```

`public_html` should show nothing or only `default.php`, and the second command should show `assets` and `manifest.json`. Then:

```bash
mv public_html public_html_backup
ln -s "$PWD/app/public" public_html
cd app
ln -s "$PWD/storage/app/public" public/storage
php artisan optimize
```

The two `ln` lines serve only Laravel's `public` folder and make uploaded logos available. Use them instead of `php artisan storage:link`, which may be blocked.

### 9. Test

- Open the site and log in.
- `https://DOMAIN/.env` must show an error, **not** the file's contents.
- Upload a logo in Company Settings, make a test sale, print a receipt and download a report.
- Try the site on a phone.
- Change the admin email to a real one under Settings → Users.
- Remove test data before the client starts using the system.

### Updating the live site later

On your computer, commit and push your changes to GitHub. If any views, CSS or JavaScript changed, build again:

```powershell
npm run build
```

On the server (connect with `ssh -p PORT USER@HOST` first). This block uses the real folder of the current live site, so it can be copied as it is. If the site moves to another domain, check the folder name with `ls ~/domains`:

```bash
cd ~/domains/sound-orchid-crane-10.hostingersite.com/app
php artisan down
git pull
composer2 install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

The prompt must end with `app$` after the first line. If it does not, stop: the `cd` failed and the rest would fail too. If a command in the middle fails, run `php artisan up` by hand so visitors do not stay on the maintenance page. `git pull` only fetches what has been pushed to GitHub, and prints `Already up to date.` when there is nothing new.

Take a database backup before any update that includes migrations. If you change `.env`, run `php artisan optimize` again.

#### Uploading a new CSS/JavaScript build

Only needed when views, CSS or JavaScript changed. Every build creates new file names, so replace the old folder instead of copying over it. Uploading to a temporary folder first keeps the old styles in place until the new ones are fully uploaded.

1. On your computer (a prompt starting with `PS D:\...`), build and upload to a temporary folder. `PORT`, `USER` and `HOST` are the SSH details from hPanel:

   ```powershell
   npm run build
   scp -P PORT -r public/build USER@HOST:domains/sound-orchid-crane-10.hostingersite.com/app/public/build_new
   ```

2. On the server, swap it in:

   ```bash
   cd ~/domains/sound-orchid-crane-10.hostingersite.com/app/public
   rm -rf build
   mv build_new build
   ```

3. Refresh the browser with Ctrl+F5.

Never upload `public/hot` (it exists only while `npm run dev` runs and would make the live site load styles from your computer). `scp` uses a capital `-P` for the port, where `ssh` uses `-p`.

### Hostinger notes

- **Backups:** the Premium plan has weekly backups only. Arrange a daily database backup (hPanel → Databases → phpMyAdmin → Export) before real business data goes in.
- **Error log:** if a page shows an error, run `grep "ERROR" storage/logs/laravel.log | tail -n 3` in the `app` folder.
- **Second site on the same account:** keep the projects apart: separate domain folder, separate database and its own deploy key (see step 3).
- **Cron jobs and queue workers:** not needed, because the code has no scheduled or queued tasks.
