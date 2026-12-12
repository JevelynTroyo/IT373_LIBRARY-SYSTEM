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

## Library system features

The app includes:

- A searchable book catalog with ISBN, publisher, category, availability filters, cover images, and private PDF/EPUB downloads.
- Copy-level inventory with generated barcode IDs, QR labels, shelf locations, and lost/damaged tracking.
- Member accounts and admin-managed member/staff/admin roles and borrowing limits.
- Staff checkouts and returns, member loan history and renewals, reservations with pickup holds, and overdue fines.
- Daily due-date/overdue email and in-app reminders, book reviews, admin reports, and audit history.

Existing installations should back up their database, then run `php artisan migrate` to apply the library feature migration. Use `php artisan storage:link` to serve cover images; digital files stay on Laravel's private local disk and are downloaded through an authenticated route.

Loan and fine defaults can be customized with these environment variables:

| Variable | Default |
| --- | ---: |
| `LIBRARY_LOAN_DAYS` | 14 |
| `LIBRARY_MAX_LOANS` | 5 |
| `LIBRARY_MAX_RESERVATIONS` | 5 |
| `LIBRARY_MAX_RENEWALS` | 1 |
| `LIBRARY_FINE_PER_DAY` | 0.50 |
| `LIBRARY_RESERVATION_HOLD_DAYS` | 3 |

Set up Laravel's scheduler in production (run `php artisan schedule:run` each minute) for daily reminders and reservation expiry. Configure a working Laravel mail transport to send email; database notifications remain available in the app. In local development, `php artisan schedule:work` runs the scheduler continuously.

New self-registered accounts are members. Accounts registered before this upgrade were assigned the `staff` role; review those roles and adjust them in the Members screen. Promote the first administrator through a trusted administrative process by updating the intended user's `role` to `admin`.
