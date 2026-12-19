# Security policy

This project is a learning-oriented release candidate, not a certified production service. Only the current development branch and future explicitly supported releases are maintained; older commits may contain insecure defaults.

## Reporting

Use GitHub's private vulnerability reporting (Security → Report a vulnerability) if enabled. If unavailable, contact the repository owner privately through their published contact method to arrange a secure channel. Do not publish credentials, personal information, or exploit details in public issues.

Include affected version, concise impact, reproduction using synthetic data, and suggested remediation if available. Do not test against systems you do not own or have permission to test.

## Deployment

Require HTTPS, a dedicated least-privilege database account, private evidence storage and backups. Serve only public/. Rotate old seeded administrator credentials, revoke sessions, and review [the deployment checklist](docs/deployment.md). No fixed response-time SLA is promised.
