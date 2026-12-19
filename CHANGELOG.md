# Changelog

## Unreleased — proposed v1.0.0

### Fixed
- Keep personal grievance lists and overview separate from the administrator's global view.
- Preserve safe text fields after validation failures; require reselecting evidence, improve keyboard access and prevent silently discarded uploads.
- Make filters work without JavaScript, preserve filter selections, and improve narrow-screen table scrolling.
- Resolved mismatched paths and database naming by separating web entry points and private code.
- Removed automatic administrator seeding and switched to explicit CLI provisioning.
- Hardened session lifecycle, CSRF checks, role and ownership checks, login throttling, and evidence storage.
- Corrected form handling, redirect-after-write behavior, and image preview input retention.

### Added
- Reproducible local Docker Compose setup, generated per-install database credentials, and separate Compose integration tests.
- Fictional-data walkthrough for new contributors and feedback instructions.
- Security and contribution documentation, issue/PR templates and MIT license.
- Automated security checks, HTTP smoke tests and a CI workflow.
- Migration instructions for existing installations.

### Breaking changes
- Document root must be public/. Set DB environment variables and import the new schema or migration.
- Old seeded credentials must be rotated and sessions revoked.
- Legacy uploaded evidence must be migrated to private storage.

Release only after required CI and local manual review pass. No production security guarantee is implied.
