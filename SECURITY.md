# Security policy

## Supported versions

This project has no released versions yet. Only the latest commit on `main` gets security fixes.

## Reporting a vulnerability

Please do not open a public issue with the details of a vulnerability.

Use GitHub's private reporting: open the **Security** tab, then **Report a vulnerability**. That opens a private advisory that only I can see.

If that form is not available, open an issue that says only that you have a security report, with no details, and I will reply with a private way to send it.

Please include:

- what the problem is and where it happens (URL or route)
- the steps to reproduce it
- what someone could do with it
- the PHP and database version you used

## What is in scope

- Login and accounts: signing in as someone else, or taking over an account
- Roles and permissions: a user reaching data their role does not allow
- Teams: a member of one team reading another team's tickets, tasks, sprints or attachments
- Clients: seeing anything outside their own company's tickets, including internal comments
- The public customer page and its ticket token link
- Uploaded files: a file that runs as code, or a path that escapes the storage folder
- Anything that exposes another user's data through the app itself

## Out of scope

- Vulnerabilities in Laravel or another dependency. Report those to the project that owns them.
- Anything that needs a compromised account, physical access or a modified browser
- Output from an automated scanner with no working reproduction
- The demo data and the demo account
- A local install with `APP_DEBUG=true` showing stack traces

## What happens next

I will confirm that I received the report, look into it, and tell you when it is fixed. This is a one-person project, so there is no bounty, but I will credit you in the fix if you want.
