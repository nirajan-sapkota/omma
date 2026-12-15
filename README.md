## LabPOS — deployment (cPanel / shared hosting, no Node.js)

This application has **no frontend build step**: no Vite, no npm, and no
`npm run build` are required on the server.

- Blade templates load plain static assets with `asset()`:
  - `public/css/app.css` — precompiled stylesheet (all Tailwind utilities
    used by the views plus the LabPOS component classes).
  - `public/js/app.js`, `public/js/thermal-printer.js`,
    `public/js/receipt-renderer.js` — plain browser ES modules
    (loaded as `<script type="module">`; relative imports work as-is).
  - `public/images/` — static images (currently unused; icons are inline SVG).
- Deploy with Composer only (`composer install`), set `.env`, run migrations.
  There is no `public/build/manifest.json` to generate or upload.
- **cPanel web root:** the domain's document root must serve Laravel's
  `public/` folder, otherwise CSS/JS return 404 (locally this is masked
  because `php artisan serve` uses `public/` as its root):
  - Preferred: point the addon/domain document root at the project's
    `public/` folder.
  - If the document root is the project folder itself (or Laravel is a
    subfolder of `public_html`), the committed root `.htaccess` rewrites
    every request into `public/` (`/css/app.css` → `public/css/app.css`),
    so it works with no extra configuration. It is ignored when the
    document root already is `public/`.
  - If Laravel sits next to `public_html` (e.g. `~/labpos`, domain root
    `~/public_html`), put the equivalent rules in `~/public_html/.htaccess`
    instead, adjusting the folder name:

    ```apache
    RewriteEngine On
    RewriteRule ^(css|js|images|favicon\.ico)(/.*)?$ labpos/public/$1$2 [L]
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ labpos/public/index.php [L]
    ```

  - Verify after deploying: `curl -I https://your-domain/css/app.css`
    must return `200` with `Content-Type: text/css`.
- Asset URLs carry a `?v=<filemtime>` cache-buster, so updated CSS/JS are
  picked up by browsers automatically.
- Existing design note: `public/css/app.css` is precompiled. If you add new
  Tailwind utility classes in Blade templates, they will not appear until
  the stylesheet is regenerated locally with Tailwind v4 and replaced.
  Plain CSS overrides can also be appended to the end of that file.

---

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
