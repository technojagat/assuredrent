# AssuredRent production

Production application source for [assuredrent.com](https://assuredrent.com).

## Repository scope

This repository tracks the production Laravel application code, migrations, tests, static assets, and compiled Vite assets. Environment-specific and runtime data stays outside Git:

- `.env` and credentials
- `vendor` and `node_modules`
- logs, caches, sessions, and generated views
- user uploads and database contents
- server-side backup folders

The `prod` branch is the production release branch. Development work belongs in the separate `assuredrent-app` repository and should be promoted here only after review and testing on `dev.assuredrent.com`.

## Local setup

Requirements: PHP 8.2+, Composer, Node.js 24+, npm, and SQLite or MySQL.

```bash
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve
```

See [DEPLOYMENT.md](DEPLOYMENT.md) for the production release and rollback process.
