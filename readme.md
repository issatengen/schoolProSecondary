# GestNotes

GestNotes is a Symfony-based school management web application (grade and student management). It appears to be built with Symfony 7.2, Doctrine ORM, Twig templates, Stimulus controllers and the Symfony Asset Mapper / Importmap setup.

## Key Points
- PHP: >= 8.2
- Framework: Symfony 7.2
- ORM: Doctrine (doctrine/orm, doctrine/doctrine-bundle)
- Frontend: Twig, Stimulus (+ asset mapper / importmap)
- Tests: PHPUnit (dev dependency)

## Features (observed from repository)
- Management of classes, students, subjects, terms, sequences and marks (templates and controllers indicate school/grade management).
- Admin UI (templates under `templates/` and `NiceAdmin/` suggest an admin theme).
- Database migrations support (doctrine/migrations).

## Requirements
- PHP >= 8.2
- Composer
- A supported database (MySQL, PostgreSQL, SQLite) with Doctrine configured
- Optional: Docker / Docker Compose (project contains `compose.yaml` files)

## Quick Setup

1. Install PHP dependencies

```bash
composer install
```

2. Copy environment file and configure

```bash
cp .env .env.local
# Edit .env.local and set DATABASE_URL and APP_ENV/APP_DEBUG as needed
```

3. Create the database and run migrations

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate
```

4. (Optional) Load fixtures if present

```bash
# php bin/console doctrine:fixtures:load
```

5. Assets / Importmap

This project uses Symfony Asset Mapper and importmap (see `composer.json` scripts). Run the auto-scripts that are executed after `composer install`, or manually install assets:

```bash
php bin/console assets:install public
php bin/console importmap:install
```

6. Run the app (local dev)

```bash
symfony server:start
# or
php -S 127.0.0.1:8000 -t public
```

Or using Docker Compose (project contains `compose.yaml` and `compose.override.yaml`):

```bash
docker compose up -d
```

7. Run tests

```bash
# Using vendor binary
vendor/bin/phpunit
# Or project-provided wrapper
bin/phpunit
```

## Project Structure (top-level)

- `assets/` — frontend JS/CSS, Stimulus controllers, importmap data
- `bin/` — console helpers and PHPUnit wrapper
- `config/` — Symfony configuration (routes, services, packages)
- `migrations/` — Doctrine migrations
- `public/` — document root (front controller: `index.php`)
- `src/` — PHP source code (controllers, entities, repositories, kernel)
- `templates/` — Twig templates (UI views)
- `tests/` — PHPUnit tests
- `var/` — cache, logs
- `vendor/` — Composer packages

## Notable Files
- `composer.json` — dependencies and scripts (Symfony 7.2, Doctrine, Twig, Stimulus)
- `public/index.php` — front controller (bootstraps `App\Kernel`)
- `config/packages/` — per-package configuration

## Configuration notes
- The project is configured for Symfony runtime and uses `symfony/flex`. Check `config/packages/*.yaml` for mailer, doctrine, security settings and adjust `.env.local` accordingly.
- License: composer.json indicates `proprietary`.

## Deployment
- You can run the app with `symfony server:start` in development or deploy using traditional PHP-FPM + Nginx/Apache setups. The included `compose.yaml` suggests a Docker-based local environment — use `docker compose up -d` to start services if the compose files are populated.

## Contributing
- Open issues and pull requests. Follow existing code style and tests. If you want, add CONTRIBUTING.md describing branch strategy and code review expectations.

## Next steps I can take
- Add environment-specific `.env.example` with DATABASE_URL template
- Add a checklist for running migrations and seeds
- Add CI config to run tests (GitHub Actions / GitLab CI)

---

The README above is based on the repository contents (Symfony 7.2 stack, Doctrine, Twig, Stimulus). If you want more project-specific documentation (screenshots, detailed features, sample env values, seed data), tell me and I will add them.


## Added resources

- `/.env.example` — template environment variables to copy to `.env.local`.
- `/.github/workflows/ci.yml` — GitHub Actions workflow to run `composer install` and PHPUnit on push/PR.
- `/src/DataFixtures/AppFixtures.php` — a sample Doctrine fixtures template (edit for your entities).
- `/data/fixtures/README.md` — instructions for loading fixtures.

Usage notes:

1. Copy `.env.example` to `.env.local` and update `DATABASE_URL`.
2. If you want to use fixtures, install the fixtures bundle: `composer require --dev orm-fixtures`.
3. CI will run automatically on push/PR to `main`/`master` once the repo is pushed to GitHub.
