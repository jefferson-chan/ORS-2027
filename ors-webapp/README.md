<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## ORS Records Webpage

The portal homepage is `/`. Users can request an account at `/register`; new accounts are stored in MySQL with a pending status and cannot sign in until an administrator approves them. Rejected requests can be reconsidered from the approvals page. Existing approved accounts remain approved. Approved users can create and view `ors_records`, upload GASS records, and export reports. Passwords are hashed by Laravel. A unique submission token prevents a retried ORS form from creating a duplicate record.

The first administrator must be bootstrapped from the server command line. To create a new account with username `admin` without using the registration form, run this in an interactive shell:

```sh
php artisan ors:create-admin admin@example.org
```

Replace the example email with your own. Enter and confirm the password at the hidden prompts; do not put it in the command, source code, or environment variables. Choose a unique, strong password. The command refuses to overwrite an existing username or email.

Alternatively, register an account and promote it:

```sh
php artisan ors:make-admin admin@example.org
```

Replace the example email with the registered account's email. The command approves that account and grants administrator access. The administrator can then approve/reject user requests at `/admin/users` and manage transaction types and their newline-separated requirements at `/admin/checklists`.

New account requests are emailed to `jefferson.delmo.31@gmail.com`. When an administrator approves a request, a confirmation is sent to the applicant from `fs.bd@gmail.com`. Rejections do not send an email. If delivery fails, the request or approval remains saved and the page reports the failure; contact the recipient directly.

To enable delivery, configure these server-side environment variables (the default `MAIL_MAILER=log` only writes emails to the log):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=fs.bd@gmail.com
MAIL_PASSWORD=your_gmail_app_password
MAIL_FROM_ADDRESS=fs.bd@gmail.com
MAIL_FROM_NAME="ORS Records Portal"
APP_URL=https://your-portal-domain
```

Enable two-step verification on the Gmail account and create an app password, if available for that account. Store the app password only in the deployment's secret environment, never in the repository. Set `APP_URL` to the public portal URL so email links work. Refresh cached configuration after updating environment variables (for example, `php artisan config:cache`), then test delivery to both addresses. Gmail or the account administrator may impose additional restrictions on SMTP access.

Lookup values are managed at `/admin/settings` and stored in the `lookup_settings` table. Checklist definitions are managed at `/admin/checklists`, stored in the `ors_checklists` table, and populate the transaction selector and checklist preview. Previously imported entries remain in the database, but Google Sheets is no longer used as a lookup source. On the ORS index, each saved record has separate **ORS + Checklist** and **Checklist A4** print controls. The combined print produces three ORS copies followed by the A4 checklist; inactive checklist types remain available for existing records.

The dashboard and its export show users only records encoded with their account email; administrators can see all records. Filter options and summary totals follow the same visibility rules. The dashboard looks up ORS status, encoding and release times, NORSA times, and received-by details in `production.ors_records` by unique `id_no`. Budget completeness counts records with `encoded_at` as received and records with `released_at` as released; its percentages cover all filtered records, including those without a production match. The live search matches ORS number, payee, office, or RC code and also filters the export. The configured MySQL user must have read access to that schema on the same server. Missing tracking values are shown as `-`.

The Reports link on the homepage opens `/reports` for all approved users. Reports include matching records from all encoders, even though the dashboard remains limited by user. Choose at least one office, PAP, document type, start date, or end date filter to view and print a summary by document type or export matching records as CSV or Excel. The optional date bounds are inclusive and use the record's creation date. CSV is a flat list of records; Excel includes summary totals as well. When opening CSV in spreadsheet software, import code columns as text to preserve their digits.

GASS and PAP/UACS lookup templates and record exports use Excel (`.xlsx`), with code columns formatted as text to preserve their digits. GASS and lookup uploads also accept CSV; when editing CSV in a spreadsheet application, import code columns as text before editing. Scientific notation and numeric Excel code cells are rejected because lost digits cannot be reconstructed. Codes previously saved in scientific notation must be corrected from the original source. Excel support requires PHP's `zip` and `gd` extensions in addition to Composer dependencies.

Administrators can also edit the homepage Box B announcement, Budget Chief name, designation, and effectivity date at `/admin/settings`. The date may be left blank until known. These are reference details on the homepage and do not change existing ORS records.

### MySQL configuration

In Laravel Cloud, set these as **server-side environment variables** for the web app. Never place the DB username/password in Blade, JavaScript, or a committed `.env` file.

Use the current connection values shown in your Laravel Cloud environment; do not rely on an old database hostname. Set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` as server-side environment variables.

Set the remaining Laravel production variables too (`APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL`). Ensure `pdo_mysql` is enabled in the deployment runtime.

### Deploy

Run migrations against the configured MySQL database after setting the production environment:

```sh
php artisan migrate --force
```

Deploy the app with its document root set to `ors-webapp/public`.

### Run locally

Copy `.env.example` to `.env`, enter the MySQL database name, username, and password in the local ignored `.env`, then run:

```sh
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

Open `http://127.0.0.1:8000`. The `ors_records` table preserves the user-facing A–T sequence; Laravel's internal numeric primary key and `submission_id` are additional implementation fields.

Run the test suite with `php artisan test`.
