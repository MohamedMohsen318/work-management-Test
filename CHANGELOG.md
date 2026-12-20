# Changelog

All notable changes to this project are recorded here. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

No version is tagged yet, so everything sits under Unreleased. The first tag will be v1.0.0, when the system is deployed. The rule for versions is in [CONTRIBUTING.md](CONTRIBUTING.md#versioning).

## [Unreleased]

### Added

- A fresh Laravel 12 application with the default migrations and the two example tests.
- Continuous integration: Pint, PHPStan with Larastan at level 5, and PHPUnit on PHP 8.2 and 8.3 against MySQL 8.0.
- Issue forms, a pull request template, CONTRIBUTING.md and SECURITY.md.
- A versioning section in CONTRIBUTING.md and this changelog.
- A login page in Arabic with validation, rate limiting and a logout route, a seeded admin account, and the tests that cover them.
- Three roles with a role-based menu, an admin-only users page behind a policy and middleware, a seeded account for each role, and the tests that cover them.
- One Blade layout with a sidebar, a header and a breadcrumb, a dashboard with live counts and a deliberate empty state, and styles that work down to phone width.
- A tickets table with a number, title, status, priority, assignee and due date, filters and search that survive pagination, a policy that keeps a member to their own tickets, and fifty seeded tickets.
- A create ticket page with validation in a form request, a service that numbers each ticket inside a transaction with a locking read, a success message with the number, and the tests that cover them.
- A ticket page with the ticket data, its assignee, creator and category, tabs for activity, tasks and attachments that each show a deliberate empty state, a view rule that keeps a member to their own ticket, and the tests that cover them.
- A category on the create form, saved with the ticket, with بدون تصنيف as the empty choice.
- A dashboard that shows the tickets the current user may see: a count per status from one grouped query, the five newest tickets, and the user, role and admin counts only for someone who may see users. The member greeting panel stands only while there is nothing to show.
- A script that stops the create form being sent twice: the first submit disables its button and gives it a label that says it is saving.
- The current menu item and the current ticket tab marked with `aria-current`, scoped table headers, a label on the pager, and an error alert beside the status alert.
- Attachments on a ticket: a media table with a polymorphic owner, a trait that writes the file and its row together and removes both, and an attachments tab that lists a ticket's files, uploads one and deletes one.
- Translations: a `model_translations` table with a polymorphic owner and one row per locale, a trait that reads and writes the fields a model names and shadows none of its columns, a description on a ticket with an English title and description beside it, and an English name for each category.
- An activity log: an `activities` table with a polymorphic subject, the actor's name copied onto the row, a recorder the ticket creation writes through, and the ticket's activity tab listing the rows newest first, fifteen a page. A row is never changed or removed.
- A ticket moves through its statuses by buttons on its own page: start, resolve, put it back in the queue, reject the fix, close and reopen. The legal moves live in one class, who may make each one is a policy rule, a member is held to starting and resolving their own ticket, a close or a reopen needs a reason, a page that went stale is refused, and every move is written to the activity log with the status it left, the status it entered and the reason.
- Comments on a ticket: a `comments` table with a polymorphic subject, the author's name copied onto the row, and a comments tab that lists a ticket's comments oldest first, fifteen a page, with a form to add one. Anyone who can see the ticket can comment, a comment is never changed or removed, and posting one writes nothing to the activity log.
- Tasks on a ticket: a `tasks` table that belongs to a ticket, a task status enum with draft, open and completed, and a tasks tab that lists a ticket's tasks with their assignee, due date and state, adds one, moves one between its states, marks an open task whose due date has passed as late, and shows a progress bar that counts completed tasks against every task that is not a draft. A draft is not work yet, so it is left out of the percentage. Anyone who can see the ticket can add and move a task, a member's task is theirs, and an admin or a project manager may give it to someone else.
- A bilingual interface: `lang/ar` and `lang/en` files for the text that is on screen today, a middleware that sets the locale from the session and then the account, a `locale` column on users with the session as the fallback, a switch in the header and on the login page, and the page direction taken from the locale so Arabic reads right to left and English left to right. One test compares the keys of the two files, another walks every screen in both locales, and a third keeps Arabic out of the views.

### Changed

- README.md replaced with a project README.
- The test suite runs against the `work_management_test` database, the way CI does.
- The ticket list asks three separate role questions instead of one, and the roles of a user are read once per request instead of once per question.
- The stylesheet writes the sidebar edge and the table alignment in logical properties, and its three button rules are one.
- A ticket's files are served through a route that runs the ticket policy, on a private disk, so a file URL no longer downloads for someone who cannot see the ticket.
- The attachment form checks the upload policy before it validates, so a ticket the user may not see answers 404 instead of validation errors.
- Storing a file drops the loaded media relation, so a file that was just stored is the one the model sees.
- The layout and menu, the tickets list, the ticket page and its four tabs, the create form, the login page, the dashboard and the users page read their text from the language files instead of holding it in the view. Validation messages, flash messages, the status, priority and task labels and the role labels follow the same files.
- A ticket's number now comes from a counter row that the create locks, so two creates take turns instead of both reading the highest number. A number that was handed out stays spent: deleting the newest ticket no longer gives its number back, so the numbers can have gaps.
- A ticket is created as open or in progress; resolved and closed come only from a move.
- The four statuses and their Arabic labels are an enum, and the model's constants read from it.

### Fixed

- A user with none of the three roles is not a member of the team: the ticket list, the create form, a create, the ticket page and its attachments are closed to them, including a ticket that names them as the assignee, and the dashboard shows them no ticket data.
- Creating a ticket opens the new ticket instead of returning to the list, where the new row sat on the last page out of sight.
- Searching for a ticket number written as `#12` finds it, and `%` and `_` in a search are matched as characters instead of acting as wildcards.
- Seeding creates the demo accounts and the sample tickets only in `local` and `testing`, and the admin password comes from `ADMIN_PASSWORD`.
- A commit that only adds a failing test stands when the fix follows in the same pull request, and the last commit of a branch stays green.
- Seeding again no longer resets the admin password: the admin is created once and an existing account is left alone. An existing account that is not an admin stops the seed instead of being promoted, `ADMIN_PASSWORD` is needed only to create the account, and the known fallback password works only in `local` and `testing`.
- The ticket seeder takes the creator from `ADMIN_EMAIL` instead of a fixed address.
- The assignee picker and its validation agree: only a user who holds a role can be assigned, and a member no longer runs the assignee query to see a filter they do not get.
- A ticket the user may not see answers 404 instead of 403, so the response does not reveal which ids exist.
- Deleting a user keeps the tickets they created instead of deleting them with them: the creator becomes null, and the ticket page shows غير معروف in its place.
- Creating a ticket tries the number again when two creates read the same max(number), so a race ends in the next number instead of a duplicate key error.
