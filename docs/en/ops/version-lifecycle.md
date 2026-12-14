<h1>Version support lifecycle</h1>

Each minor version (x.y) starts its support period on the day x.y.0 is released. Feature support lasts 1 month, during which fixes, small features, and security fixes are accepted; after that, only security fixes, up to 6 months after release. Minor versions come roughly once a month.

Support dates are fixed at release time; they can only be extended, never pulled forward.

## Dates by branch

| Branch | Release date | Feature support until | Security support until | Final version |
| --- | --- | --- | --- | --- |
| 1.17 | 2026-12-08 | 2027-01-08 | 2027-06-08 | 1.17.3 |
| 1.16 | 2026-12-06 | 2027-01-06 | 2027-06-06 | 1.16.6 |
| 1.15 | 2026-12-05 | 2027-01-05 | 2027-06-05 | 1.15.1 |
| 1.14 | 2026-12-04 | 2027-01-04 | 2027-06-04 | 1.14.3 |
| 1.13 | 2026-12-04 | 2027-01-04 | 2027-06-04 | 1.13.1 |
| 1.12 | 2026-12-02 | 2027-01-02 | 2027-06-02 | 1.12.5 |
| 1.11 | 2026-11-29 | 2026-12-29 | 2027-05-29 | 1.11.2 |

Versions before 1.11 are no longer supported.

Security issues are only fixed for versions still in their support period; how to report them is in [SECURITY.md](SECURITY.nomen). The "Nomen support" item in the admin's Site Health shows which phase the current version is in; below the minimum supported version, both automatic updates and the dashboard also show a notice.
