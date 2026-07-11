# Armorbullet panel — task checklist

Work **top to bottom**. Mark `[x]` when done. Details: `PANEL_ROADMAP.md`.

## Now / next

- [x] **T1** — App project page (Railway-style) for Node/Python/Go — does **not** redesign main account UI
- [x] **T2** — File manager: browse / upload / edit / delete (jailed) + expiring `/panel/fm?t=` links
- [x] **T3** — WordPress one-click install + Hostinger/cPanel-style auto-login (`/panel/wp`, `/panel/wp-install`)
- [x] **T4** — DNS check (@ + www) + free SSL when DNS ready (Hosting + SSL pages)
- [x] **T5** — Database tab (plan slots + reset password) + Hostinger-style subdomains → folder
- [x] **T6** — Node.js stack (scaffold, env, build, start/stop/restart, logs)
- [x] **T7** — Python stack (venv, requirements, env, start/stop/restart, logs)
- [x] **T8** — Go stack (main.go scaffold, go build, env, start/stop/restart, logs)
- [x] **T9** — ZIP + Git deploy (+ redeploy last Git, history)
- [x] **T10** — Logs viewer (app / access / error / combined)
- [x] **T11** — Terminal (SSH info + jailed console, plan-gated)
- [x] **T12** — Admin: dashboard, customers, services + re-provision, invoices, plans

## Product decisions (locked)

| Decision | Choice |
|----------|--------|
| Customer aaPanel login | **No** |
| File upload | **Our file manager** (+ FTP already on plans) |
| WordPress | **Yes** — first-class on PHP |
| Stacks | PHP, WordPress, Node, Python, Go |
| Plan limits | Always apply (disk, DB, FTP, SSL, SSH) |
| External DNS | A → server IP; change domain in Hosting |

## Roadmap complete

All T1–T12 panel tasks are implemented. Polish items (auto reverse-proxy, phpMyAdmin SSO, WebSocket SSH) can ship later.
