<h1>Family and guardianship</h1>

Built for underage accounts: one family group, several guardians, and the supervised accounts. **Off by default**; to use it, turn on `guardians` under `app.features` in `config/installed.php` (or `FEATURE_GUARDIANS=1`).

## What appears once it's on

| Capability | Description |
| --- | --- |
| Age-of-consent check | registration decides whether the account is a minor by country (`config/consent-age.php`) |
| Parental consent | a minor account either has a verified email or a parent confirms (`consent_at`) |
| Parent email | a parent's address can receive confirmation mail for the child |
| Family page | `/family`: manage members, invitations, and removing relationships |

The age table is per country; countries not listed use `default` (16). The values are a product decision; the legal basis is written in `config/consent-age-sources.php`.

## Data

```
family_groups    family groups (have a unid)
family_members   members: who is whose guardian, invitation state, whether the relationship was removed
```

A minor account belongs to one family group; a guardian can be in several groups. **Removing a relationship isn't deleting a row** — a time is marked, leaving an audit trail.

## Pages and endpoints

| Path | Purpose |
| --- | --- |
| `/family` | family page: member list, pending invitations |
| `POST /family/invite-parent` | invite a parent |
| `POST /family/accept` | accept an invitation |
| `POST /family/guardian/add` | add a guardian |
| `POST /family/child/create` | create a child account |
| `POST /family/child/profile` | parent changes the child's gender / date of birth |
| `POST /family/claim`, `/claim/send` | claim (bind the child account to the current family) |
| `POST /family/leave` | leave the family group |
| `POST /family/release` | end a guardianship relationship |
| `POST /family/child/reset`, `/reset/send` | reset the child's password |
| `GET /family/child/status` | child account status |

## Relationship to the verification gate

After sign-in, the "email verification gate" lets two cases through:

1. `users.email_verified = 1` (the account's own email is verified);
1. `FamilyHelper::guardianConfirmed($userId)` is true (a parent confirmed).

So a child account can have no email at all and still get to normal use through the parent path. **This also means parent-confirmed accounts skip email verification** — deliberately, otherwise underage children couldn't use the service.

## Checking guardianship in plugins

Don't write your own SQL:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // Allow the guardian to view some of the child's data
}
```

`FamilyHelper` also has `childMembership()`, `guardianConfirmed()` and `createUnclaimedGroup()`.

## Pitfalls

- **The feature toggle only turns it on or off, it doesn't change the verdict**: once on, the age of consent is still computed per `consent-age.php`; enabling the feature doesn't loosen it.
- **A child account having "no email" is normal**: don't assume every account has an email in plugins.
- **Parent email and parent account are different things**: a parent may have no account, just a receiving address.
- **Ending guardianship takes effect immediately**: afterwards the child account is back to "must verify its own email" and may be bounced to the activation page.
- **The age-of-consent table needs maintenance**: follow changes in the law, and restart after editing (PHP re-reads config files).

## Checklist

- [ ] `features.guardians` enabled
- [ ] `consent-age.php` has the ages for the target countries
- [ ] Parents can receive invitation mail (SMTP works)
- [ ] A child account can be confirmed by a parent and then used normally
- [ ] Behavior after ending guardianship matches expectations
