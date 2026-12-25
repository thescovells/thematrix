# Security Policy — Plot Twist

## Supported Versions

Security fixes are applied to the `main` branch and deployed to `https://scovell.xyz/plot-twist/`.

## Reporting a Vulnerability

Please do **not** open a public GitHub issue for security vulnerabilities.
Instead, report security issues privately via https://scovell.xyz/help.php?app=plot-twist or GitHub private vulnerability reporting.

We aim to acknowledge reports within 72 hours and provide a remediation timeline once verified.

## Security Architecture & Controls

- **Session & Cookie Isolation:** Session cookie `plot_twist_session` and survey cookies are scoped strictly to `/plot-twist/` with `HttpOnly`, `SameSite=Lax`, and `Secure` (over HTTPS).
- **CSRF Protection:** All state-changing POST/PUT/DELETE/PATCH requests to `/plot-twist/api/*` and `authenticate.php` require a valid per-session CSRF token (`X-CSRF-Token` header or `csrf_token` field).
- **User & Collaborator Scoping:** All project queries are scoped to the authenticated user or authorized collaborator via PDO prepared statements.
- **Web Server Hardening:** `.htaccess` disables directory listings (`Options -Indexes`), blocks dotfiles (`.git`, `.env`, `.vscode`), blocks direct access to `config*.php`, `*.sql`, `*.md`, and sets `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy` headers.
- **No Secrets or Client Data in Git:** Database credentials use gitignored `config.local.php`, and no client-specific data is stored in the repository.
