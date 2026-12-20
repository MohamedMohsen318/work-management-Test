# Work Management System

A work management system for a small software team: tickets, tasks, a backlog and sprints in one place, plus reports and a public page a customer can use to follow their own ticket.

I am building it in the open as a portfolio project, one issue and one pull request at a time.

## Languages

The interface is bilingual: every screen that exists today reads its text from `lang/ar` and `lang/en`, the reader picks the language from a switch in the header, and the choice is kept on the account with the session as the fallback. The direction follows the language, so Arabic reads right to left and English left to right.

The data is written in Arabic, so the columns hold the Arabic wording. A record can also carry a translation for another locale in `model_translations`: a ticket keeps an English title and description beside the Arabic ones, and every category keeps an English name. A page shows the translation of the reader's locale, then the configured fallback locale, then the column, so a missing translation never leaves a blank.

## Status

Early. What exists today: a login page and logout, three roles with a role-based menu, one shared layout every page uses, an admin-only users page behind a policy, a dashboard that shows the tickets a person may see with a count per status and the five newest, a tickets table with filters, search and pagination, a create form that saves a category and numbers each ticket inside a transaction, and a ticket page with status buttons that offer only the moves the workflow allows, its own tabs, an activity tab that lists what happened to the ticket, a comments tab where anyone who can see the ticket can leave a comment and a comment is never changed or removed, the attachments tab listing a ticket's files with an upload form and a delete, a tasks tab where anyone who can see the ticket can add a task with an assignee, a due date and a state, start it, complete it, reopen it, and read a progress bar that counts a draft task as not work and marks an open task past its due date as late, a description on a ticket with an English title and description beside it, and an English name for every category. One rule decides who sees what: an admin and a project manager see every ticket, a member sees only the tickets assigned to them. The interface is bilingual, Arabic and English, with the direction following the language. The seed gives each role an account, the pages have tests, and continuous integration runs the three gates. There is no sprint yet. I keep this section honest as the work lands, so read the roadmap as the plan, not as a description of what exists.

## Who it is for

Small teams that run client work on tickets and sprints and still need to hand a customer a simple status page. A team sees only its own tickets, roles decide what a person can do, and a customer gets a read-only link to their own ticket.

## Stack

- PHP 8.2 or newer, Laravel 12
- Blade views and plain CSS in `public/css`, no build step. The Tailwind and Vite toolchain is installed but not used yet.
- SQLite for a quick local start, MySQL 8 for the tests and in CI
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

Attachments live on the private `local` disk, under `storage/app/private`. They are served through `tickets/{ticket}/attachments/{media}/download`, which runs the ticket policy first, so a file has no public URL and `storage:link` is not needed for them. `MEDIA_DISK` moves them to another disk.

To use MySQL instead, create an empty database, set the `DB_*` values in `.env`, and run `php artisan migrate` again.

### The tests need MySQL

The tests never run on SQLite. `phpunit.xml` sets `DB_CONNECTION=mysql` and the database `work_management_test`, and takes the host, the port, the user and the password from `.env`, so create that database once before the first run:

```sql
CREATE DATABASE work_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

The credentials it expects are `DB_USERNAME` and `DB_PASSWORD` from your `.env`; CI uses `root` and `root` against MySQL 8.0. The suite migrates that database from scratch on every run, so give it a database of its own and never point it at the one you work in.

## Seed the database

```powershell
php artisan db:seed
```

The seed always creates the three roles, the four categories and one admin. In `local` and `testing` it also creates a project manager, a member and fifty sample tickets. Production never gets the demo accounts or the sample tickets, and asking for either seeder directly with `--class` refuses outside `local` and `testing` too.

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

### The demo accounts

In `local` and `testing` the seed also creates one account per role, so a fresh clone can log in straight after `php artisan db:seed`:

| Role | Email | Password |
| --- | --- | --- |
| Admin | the address in `ADMIN_EMAIL`, `admin@work-management.test` by default | the value of `ADMIN_PASSWORD`, or `Admin@12345` when it is empty |
| Project manager | `manager@work-management.test` | `Manager@12345` |
| Member | `member@work-management.test` | `Member@12345` |

Those passwords are written for local work only, which is why the two demo seeders refuse to run outside `local` and `testing`.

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
- Tickets: the list, creating one with a number that is never handed out twice, the details page, and the status rules in one place
- Work: comments and attachments, an activity timeline, tasks, backlog ordering, sprints that close safely
- Finding things: notifications, search, reports and export
- The customer page, users and team scoping, Arabic and English with RTL
- Polish, deploy, then v1.0.0

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Nothing goes to `main` without a pull request and a green CI run.
