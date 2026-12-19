# Rules for an assistant working in this repository

This file tells an AI assistant how to work here: the gates, the git convention and the rules that keep the history honest. It describes the repository, not who wrote which line.

## The three gates

The last commit of every branch passes all three. A commit that only adds a failing test is allowed when the fix follows in the same pull request; the pull request body names that commit and shows its failing output. Every other commit passes all three before it is committed:

```powershell
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit
```

Run them yourself and put the output in the pull request. Fix the cause, never the gate: do not lower the Larastan level, do not add ignore rules to `phpstan.neon` to silence a warning, and do not skip or delete a test to get green.

## Tests

A failing test is a finding. Never edit a test so that it passes: if a test asserts the wrong thing, say so and propose the fix in the pull request. A new feature arrives with tests for its behaviour, and a bug fix arrives with a test that failed before the fix.

## Branches and commits

One branch per change, named `<type>/<short-name>`: `feat/tickets-list`, `fix/overdue-count`, `docs/readme`.

Commits use the same prefixes, imperative and lowercase after the colon:

```
feat: add the tickets list page
fix: count only open tasks as overdue
```

Types: `feat`, `fix`, `docs`, `test`, `refactor`, `ci`, `chore`, `build`, `style`. One commit per logical step, pushed as it is made.

## main

Never push to `main`, never force push, never rewrite a branch someone else may have pulled. Every change goes through a pull request against `main`, with CI green, and is merged with a merge commit. The branch is kept after the merge, so a phase can be reviewed later.

## Where things live

- `app/Http/Controllers` for controllers, `app/Models` for models, `app/Providers` for service providers
- `routes/web.php` for the web routes
- `resources/views` for Blade views, `resources/css` and `resources/js` for the front end
- `database/migrations` for schema changes, `database/seeders` and `database/factories` for demo data
- `tests/Feature` for tests that go through HTTP, `tests/Unit` for pure logic
- `.github` for CI, the issue forms and the pull request template

Follow the layer that already exists before adding a folder, and say why in the pull request when you add one.

## Rules

- Keep the Status section of `README.md` true. It describes what exists, not what is planned.
- Do not add a dependency, a service or a config flag without saying in the pull request what it is for.
- Never commit `.env`, keys, tokens or anything from `vendor/` or `storage/`.
- Do not bump a version or create a tag. Versions follow the rule in [CONTRIBUTING.md](CONTRIBUTING.md#versioning).
- Write the pull request body in the shape of the template, and keep its claims to what the gates and the screenshots show.
- Comments in code explain why, not what. No commented-out code.
