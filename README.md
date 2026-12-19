# Work Management System

A work management system for a small software team: tickets, tasks, a backlog and sprints in one place, plus reports and a public page a customer can use to follow their own ticket.

I am building it in the open as a portfolio project, one issue and one pull request at a time.

## Status

Early. What exists today: a login page and logout, three roles with a role-based menu, one shared layout every page uses, an admin-only users page behind a policy, a dashboard that shows the tickets a person may see with a count per status and the five newest, a tickets table with filters, search and pagination, a create form that saves a category and numbers each ticket inside a transaction, and a ticket page with its own tabs. One rule decides who sees what: an admin and a project manager see every ticket, a member sees only the tickets assigned to them. The seed gives each role an account, the pages have tests, and continuous integration runs the three gates. There is no task and no sprint yet. I keep this section honest as the work lands, so read the roadmap as the plan, not as a description of what exists.

## Who it is for

Small teams that run client work on tickets and sprints and still need to hand a customer a simple status page. A team sees only its own tickets, roles decide what a person can do, and a customer gets a read-only link to their own ticket.

## Stack

- PHP 8.2 or newer, Laravel 12
- Blade views and plain CSS in `public/css`, no build step. The Tailwind and Vite toolchain is installed but not used yet.
- SQLite for a quick local start, MySQL 8 in CI
- PHPUnit 11 for tests, Larastan at level 5 for static analysis, Pint for code style
- GitHub Actions running the three gates on PHP 8.2 and 8.3

## Run it locally

You need PHP 8.2 or newer and Composer. Node 20 or newer is needed only if you change the CSS or the JavaScript.

```powershell
git clone https://github.com/MohamedMohsen318/work-management-system.git
cd work-management-system
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The first `migrate` offers to create `database/database.sqlite`; answer yes. The application runs at http://localhost:8000.

To use MySQL instead, create an empty database, set the `DB_*` values in `.env`, and run `php artisan migrate` again.

## Seed the database

```powershell
php artisan db:seed
```

The seed always creates the three roles, the four categories and one admin. In `local` and `testing` it also creates a project manager, a member and fifty sample tickets. Production never gets the demo accounts or the sample tickets.

### The first admin

The admin seeder creates one account, once. Put its address and password in `.env` before seeding:

```
ADMIN_EMAIL=you@example.com
ADMIN_PASSWORD=a-long-password-only-you-know
```

On a server, seed with `php artisan db:seed --force`, because Laravel asks for confirmation in production.

- Outside `local` and `testing`, `ADMIN_PASSWORD` is required to create the account, and the seed stops without it. Only local work and the tests fall back to a known password.
- The seeder never changes an account that already exists. Seeding again keeps the password, so you can remove `ADMIN_PASSWORD` from `.env` after the first run.
- If `ADMIN_EMAIL` belongs to an account that is not an admin, the seed stops instead of promoting it. Use a new address, or give that account the admin role yourself.

## The three gates

```powershell
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit
```

`pint --test` checks the code style (`vendor/bin/pint` fixes it), `phpstan analyse` runs Larastan at level 5 from `phpstan.neon`, and `phpunit` runs the tests. The flag on the analyser is the one CI uses: PHP's default `memory_limit` of 128M is not enough for it. CI runs all three on PHP 8.2 and 8.3 against MySQL 8.0. A pull request with a failing gate is not ready.

## Roadmap

Each phase is its own issue and pull request.

- Accounts: login, roles, a role-based menu, the app shell and the dashboard
- Tickets: the list, creating one with a gapless number, the details page, and the status rules in one place
- Work: comments and attachments, an activity timeline, tasks, backlog ordering, sprints that close safely
- Finding things: notifications, search, reports and export
- The customer page, users and team scoping, Arabic and English with RTL
- Polish, deploy, then v1.0.0

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Nothing goes to `main` without a pull request and a green CI run.
