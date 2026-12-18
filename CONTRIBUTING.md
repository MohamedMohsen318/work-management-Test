# Contributing

This is my work management system: tickets, tasks, backlog, sprints and reports for a small team, built with Laravel 12 and Blade. I build it in phases, one issue and one pull request at a time.

Issues and pull requests are welcome. Keep a change small and say why in the pull request; one change per pull request is easier to review.

## Run it locally

You need PHP 8.2 or newer and Composer. SQLite is the default and needs nothing extra.

```powershell
git clone https://github.com/MohamedMohsen318/work-management-system.git
cd work-management-system
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The first `migrate` offers to create `database/database.sqlite`; say yes. The app is at http://localhost:8000.

To use MySQL instead, create an empty database, set the `DB_*` values in `.env`, and run `php artisan migrate` again. If you change anything under `resources/`, run `npm install` and `npm run dev` once.

## The three gates

```powershell
vendor/bin/pint --test
vendor/bin/phpstan analyse
php vendor/bin/phpunit
```

`pint --test` checks the style (`vendor/bin/pint` fixes it), `phpstan analyse` runs Larastan at level 5 from `phpstan.neon`, and `phpunit` runs the tests. Locally the tests use the database in `.env`. CI runs all three on PHP 8.2 and 8.3 against MySQL 8.0.

A pull request with a failing gate is not ready.

## Branches and commits

One branch per change, named `<type>/<short-name>`: `feat/tickets-list`, `fix/overdue-count`, `docs/contributing`.

Commits use the same prefixes, imperative and lowercase after the colon:

```
feat: add the tickets list page
fix: count only open tasks as overdue
```

Types: `feat`, `fix`, `docs`, `test`, `refactor`, `ci`, `chore`, `build`, `style`. One commit per logical step.

## Pull requests

Every change goes through a pull request, mine included. Nothing is pushed to `main` directly.

1. Open an issue for anything bigger than a typo.
2. Branch, commit, push.
3. Open the pull request against `main` and fill in the template.
4. Wait for CI to pass.
5. I merge with a merge commit and delete the branch.

If a change touches a page, add a before and after screenshot.
