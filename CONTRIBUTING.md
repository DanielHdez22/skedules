# Contributing

Thanks for considering a contribution to Skedules.

## Philosophy

Skedules is a **pure-logic** library. It never touches the database, never owns models, and never ships migrations. The host application always persists with its own schema. Contributions must respect that boundary: new features compute, validate, price, and structure data — they do not persist it.

## Getting started

```bash
composer install
vendor/bin/phpunit
```

## Coding standards

- PSR-12 / [PER Coding Style 3.0](https://www.php-fig.org/per/coding-style/)
- Strict types where meaningful
- English identifiers, comments only when truly necessary
- DTOs are `readonly` where possible
- Enums are the core value of the library: keep them lean and label-less unless a `label()` genuinely helps

## Tests

- Every service and every builder action must have coverage.
- New functionality is not merged without green tests.

```bash
composer test
```

## Commit messages

Use [Conventional Commits](https://www.conventionalcommits.org/):

```text
feat(availability): support buffer minutes between bookings
fix(builder): detect conflicts for the requested slot
docs(examples): add hotel persist-and-cancel flow
```

## Branching

Short-lived branches per change. No merge commits.

## Pull requests

- Keep PRs small and focused.
- Describe the change and the tradeoffs.
- Confirm the change stays DB-free (no Eloquent calls, no migrations, no models).