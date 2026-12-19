# Contributing

This is my work management system: tickets, tasks, backlog, sprints and reports for a small team, built with Laravel 12 and Blade. I build it in phases, one issue and one pull request at a time.

Issues and pull requests are welcome. Keep a change small and say why in the pull request; one change per pull request is easier to review.

## Run it locally

You need PHP 8.2 or newer and Composer. SQLite is the default for local work and needs nothing extra; the tests still need MySQL, as the gates below say.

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
vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit
```

`pint --test` checks the style (`vendor/bin/pint` fixes it), `phpstan analyse` runs Larastan at level 5 from `phpstan.neon`, and `phpunit` runs the tests. The tests always run on MySQL: `phpunit.xml` sets the connection and the database `work_management_test`, and takes the credentials from `.env`. Create that database before the first run, and never point it at the database you work in. CI runs all three on PHP 8.2 and 8.3 against MySQL 8.0.

A pull request with a failing gate is not ready.

## Branches and commits

One branch per change, named `<type>/<short-name>`: `feat/tickets-list`, `fix/overdue-count`, `docs/contributing`.

Commits use the same prefixes, imperative and lowercase after the colon:

```
feat: add the tickets list page
fix: count only open tasks as overdue
```

Types: `feat`, `fix`, `docs`, `test`, `refactor`, `ci`, `chore`, `build`, `style`. One commit per logical step.

## Working with AI assistants

AI coding assistants are used in this project. A change made with one follows
the same rules as any other change.

- Say in the pull request when an assistant wrote or substantially shaped the
  change. The author still reviews it and answers for it.
- Run the three gates yourself and put the output in the pull request. An
  assistant's claim that they pass is not evidence.
- Fix the cause, never the gate: do not lower the Larastan level, do not add
  ignore rules to `phpstan.neon`, and do not skip or delete a test to get green.
- A failing test is a finding. Never edit a test so that it passes: if a test
  asserts the wrong thing, say so and propose the fix in the pull request.
  A new feature arrives with tests, and a bug fix arrives with a test that
  failed before the fix.
- Do not add a dependency, a service or a config flag without saying in the
  pull request what it is for.
- Never commit `.env`, keys, tokens or anything from `vendor/` or `storage/`.
- Keep the Status section of the README true: it describes what exists, not
  what is planned.
- Comments explain why, not what. No commented-out code.
- Never force push, and never rewrite a branch someone else may have pulled.

## Pull requests

Every change goes through a pull request, mine included. Nothing is pushed to `main` directly.

1. Open an issue for anything bigger than a typo.
2. Branch, commit, push.
3. Open the pull request against `main` and fill in the template.
4. Wait for CI to pass.
5. I merge with a merge commit and delete the branch.

If a change touches a page, add a before and after screenshot.

## Versioning

Versions follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html), written as `MAJOR.MINOR.PATCH`.

- `MAJOR` changes when a release breaks something a user relies on: a route removed, a permission tightened, a stored format that no longer matches.
- `MINOR` changes when functionality is added and everything that worked still works.
- `PATCH` changes for a fix that adds no functionality.

The rules:

- A version is a git tag on `main`, written `v1.4.2`, created after the pull request that completes the release is merged. Never on a branch, never moved, never reused.
- Every tag gets its section in [CHANGELOG.md](CHANGELOG.md) in the same pull request, and the date in that file is the tag date.
- Until the first release the work is unreleased and lives under `[Unreleased]`. The first tag will be `v1.0.0`, when the system is deployed.
- A tag is never created without an explicit decision from me. Until then a change ships as a merge to `main` and nothing more.
