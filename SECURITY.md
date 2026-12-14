<h1>Reporting security issues</h1>

Email [id@caellab.com](mailto:id@caellab.com) instead of opening an issue. You'll get a confirmation reply.

Include three things in the email: which version (the version number and commit shown on `/special/version`), how to reproduce, and what you can access. If you can read other people's sessions, tokens or password hashes, mark that clearly — it gets priority handling.

Authentication bypass, privilege escalation, reading another account's data, XSS, CSRF, SQL injection, command execution and uploaded files being executed as scripts all count; if you're not sure, email to ask — no need to decide first.

## Supported scope

Security updates cover versions still within their support period. From 1.20 on, each minor version (x.y) receives security fixes for 6 months after release, and regular fixes for the first 1 month as well; earlier versions are no longer fixed, unless a major vulnerability with wide impact shows up. Dates for each line are in [Version lifecycle](docs/ops/version-lifecycle.md).

## After a fix

Patches ship in the next release; the release notes only say which part was fixed, not how to exploit it. Credit is given if you want it; if you don't, you stay anonymous.
