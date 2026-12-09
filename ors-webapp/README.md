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

This app replaces the Apps Script spreadsheet write with an authenticated webpage backed by MySQL. It creates `ors_records` for the requested fields, generates `ORS-00001`-style IDs, stamps creation time, and stores the signed-in user's email. A unique submission token prevents a retried form from creating a second record.

After login, `/` now opens the ORS Template 2027 portal homepage. The database form and saved-record list are available from its **Open ORS Records** button at `/ors`; `/login` remains the separate sign-in page. Visitors can create an account from the login page at `/register`. Registration is open to anyone, and every registered account can access the same ORS records and exports.

### MySQL configuration

In Laravel Cloud, set these as **server-side environment variables** for the web app. Never place the DB username/password in Blade, JavaScript, or a committed `.env` file.

```dotenv
DB_CONNECTION=mysql
DB_HOST=db-a35f1d49-45ff-4301-81cd-fad18e287a3b.ap-southeast-1.public.db.laravel.cloud
DB_PORT=3306
DB_DATABASE=<database name from Laravel Cloud>
DB_USERNAME=<database username from Laravel Cloud>
DB_PASSWORD=<database password from Laravel Cloud>
```

Set the remaining Laravel production variables too (`APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL`). Ensure `pdo_mysql` is enabled in the deployment runtime.

### Deploy and create the first user

Run migrations against the configured MySQL database:

```sh
php artisan migrate --force
```

Create a login account from the server/CLI if needed. The command prompts for a username and password:

```sh
php artisan ors:user encoder@example.org "Encoder Name"
```

The command prompts for a password without echoing it and requires at least 12 characters. Public registration is also available at `/register`. Deploy the app with its document root set to `ors-webapp/public`.

### Run locally

Copy `.env.example` to `.env`, enter the MySQL database name, username, and password in the local ignored `.env`, then run:

```sh
composer install
php artisan key:generate
php artisan migrate
php artisan ors:user encoder@example.org "Encoder Name"
php artisan serve
```

Open `http://127.0.0.1:8000`. The `ors_records` table preserves the user-facing A–T sequence; Laravel's internal numeric primary key and `submission_id` are additional implementation fields.

Run the test suite with `php artisan test`.
