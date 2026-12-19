# Review and deployment checklist

Before any production use:

- [ ] Review the PR, all GitHub Actions results and tests on your supported PHP/MySQL versions.
- [ ] Confirm ownership and licensing of code and bundled assets.
- [ ] Back up the database, rotate leaked/seeded credentials, revoke sessions, and review account privileges.
- [ ] Configure HTTPS, secure cookies, PHP error logging, and the public/ document root.
- [ ] Verify configuration and evidence directories cannot be fetched over HTTP.
- [ ] Configure database/storage backups, retention, file permissions, malware scanning and rate limits appropriate for your environment.
- [ ] Run two-citizen and admin authorization tests, upload tests, logout tests and browser accessibility checks.
- [ ] Review privacy requirements; do not collect real citizens' data without legal authority, safeguards and a retention policy.
- [ ] Enable private vulnerability reporting and review dependencies, CDN use, monitoring and incident response.
- [ ] Document any remaining limitations and have an independent security review before deployment.

The built-in PHP web server and PG_ALLOW_HTTP=1 are development-only. Database throttling is a basic fixed-window per-account/IP combination; production deployments need additional edge limits and monitoring, particularly behind proxies. The application does not implement password recovery, email verification or MFA.

The Docker Compose quick start is also development-only. Its ports are bound to loopback; it deliberately does not provide production HTTPS, hosted backups, or a public demo service.
