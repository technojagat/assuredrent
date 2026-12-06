# AssuredRent

Laravel application source for AssuredRent. The `main` branch deploys to the development environment at [dev.assuredrent.com](https://dev.assuredrent.com).

## Repository scope

This repository tracks application code, migrations, tests, static assets, and compiled Vite assets. Environment-specific and runtime data stays outside Git:

- `.env` and credentials
- `vendor` and `node_modules`
- logs, caches, sessions, and generated views
- user uploads and database contents
- historical server-side backup folders

The development server keeps its own `.env`, MySQL database, and uploaded media when application code is deployed.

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

## Development workflow

1. Create a branch from `main`.
2. Make and test changes locally.
3. Commit and push the branch.
4. Open a pull request into `main`.
5. After CI passes, merge the pull request. Hostinger deploys the updated `main` branch to the development site.

Do not commit secrets, production data, uploads, or server logs. See [DEPLOYMENT.md](DEPLOYMENT.md) for deployment and rollback notes.

CI currently validates dependency installation, PHP syntax, and the frontend build. The inherited migration history cannot yet recreate the database from zero because several legacy migrations assume an already-evolved schema; use the cloned development database until that debt is resolved.
