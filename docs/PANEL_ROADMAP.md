# Armorbullet Customer Panel Roadmap

Goal: a **Railway-style** control panel — clean, fast, one place for every service.  
Customers **never need aaPanel**. We automate the server; they manage apps in **our** UI.

Status legend: `[ ]` todo · `[~]` partial · `[x]` done

---

## Already in place (baseline)

- [x] Account shell (sidebar, theme, breadcrumbs)
- [x] Cart, checkout, invoices, notifications
- [x] Payments hooks + manual pay
- [x] aaPanel API: create site, DB, FTP, SSL attempt
- [x] Plan entitlements (starter / business / pro)
- [x] Hosting list + DNS guide + change domain
- [x] Domains list (post-provision)
- [x] Landing + legal pages

---

## Phase A — Panel foundation (feel like Railway)

### A1. Service project model
- [ ] Treat each paid hosting row as a **Project** (name, status, stack, domain)
- [ ] Project overview page: health, domain, plan limits, quick actions
- [ ] Empty states with clear “Deploy” CTAs

### A2. Unified “Projects” home
- [ ] Dashboard cards: Hosting / WordPress / Node / Python / Go / Domains
- [ ] Search + filter by stack or status
- [ ] Railway-like layout: left nav, main canvas, soft cards, sharp focus on primary action

### A3. Visual design system for panel
- [ ] Consistent project header (name, status pill, domain)
- [ ] Tab pattern: Overview | Files | Deploy | Database | Domains | Settings | Logs | Terminal
- [ ] Loading / success toasts already via AbAlert — standardize usage

---

## Phase B — Stacks (what they can run)

### B1. PHP hosting (shared / classic)
- [x] Provision site via aaPanel
- [ ] Project type `php` on service meta
- [ ] Document root, PHP version selector (plan-allowed versions)
- [ ] Restart PHP / clear OPcache (API if available)

### B2. WordPress (one-click)
- [x] Detect / offer **WordPress** as deploy type on a PHP project
- [x] One-click install (download WP into docroot, create wp-config from DB meta)
- [x] Show admin URL, set admin user/pass once, store only non-secret hints
- [ ] Optional: auto-install popular plugins (cache, SSL) — later
- [x] WP-specific panel: `/panel/wp` + `/panel/wp-install` + Hostinger/cPanel-style one-click auto-login (2 min, once)
- [x] Account entry: Hosting card buttons + Hosting → WordPress nav + project WP tab

### B3. Node.js
- [x] Project type `nodejs`
- [x] Create app directory + package layout on server (scaffold package.json + server.js)
- [x] Start/stop/restart via PM2 or nohup
- [x] Env vars UI (KEY=value → .env), start command, port
- [ ] Deploy via Git URL or zip upload (T9)
- [ ] Auto reverse-proxy domain → app port (later)

### B4. Python
- [x] Project type `python`
- [x] venv + requirements.txt deploy path
- [x] Process management (PM2 / nohup; gunicorn/uvicorn via custom start)
- [x] Env vars + start command

### B5. Go (Golang)
- [x] Project type `golang`
- [x] Scaffold main.go + go.mod; build via `go build -o app` (or upload binary named `app`)
- [x] Process manager (PM2 / nohup)
- [x] Port + env vars

### B6. Stack picker at order / first deploy
- [ ] After pay: “What are you building?” → PHP | WordPress | Node | Python | Go
- [ ] Limits still from **plan** (disk, sites, DBs, FTP, SSL, SSH)

---

## Phase C — Files (no aaPanel for customers)

### C1. File manager (core)
- [ ] Browse directories under project path only (jail)
- [ ] Upload files / zip
- [ ] Create folder, rename, delete, download
- [ ] Edit text files in browser (code editor, monospace)
- [ ] Breadcrumb path, safe path validation (no `..` escape)

### C2. File manager (nice-to-have)
- [ ] Drag-and-drop upload
- [ ] Image preview
- [ ] Zip extract
- [ ] Permission display (read-only for most users)

### C3. Backend for files
- [ ] Prefer **aaPanel files API** or SFTP as server-side driver
- [ ] Never expose panel root; only `/www/wwwroot/{site}/...`

---

## Phase D — Terminal & logs (controlled)

### D1. Web terminal (optional / plan-gated)
- [x] SSH/SFTP info + jailed command runner **only** for plans with SSH entitlement
- [x] Jail to project path; blocked dangerous commands; audit trail
- [x] Command timeout 30s
- [x] Disable by default on Starter

### D2. Logs (all plans)
- [x] View last N lines of web/error log (and app log for Node/Python/Go)
- [x] Refresh / source switcher (app, access, error, combined)
- [x] No full root log access

### D3. “Console” UX without full SSH
- [x] Start/stop/restart on app stacks; deploy history list

---

## Phase E — Domains, SSL, DNS

### E1. Already started
- [x] DNS A-record instructions for external registrars
- [x] Change/connect domain on hosting service
- [x] Server IP for DNS

### E2. Next
- [x] “Check DNS” button (A record → server IP)
- [x] Auto SSL when DNS OK (auto_ssl already on in config)
- [x] www + root domain status badges
- [ ] Multiple domains / aliases per project

---

## Phase F — Databases & credentials

### F1. Already
- [x] Create MySQL with site (plan-based)
- [x] Show DB name/user/password on Hosting card

### F2. Next
- [x] Database tab: list DBs for project, create extra up to plan `db_slots`
- [x] Reset DB password
- [ ] Optional phpMyAdmin one-click (tokenized, single DB) — later
- [x] Subdomains → folder under main site (Hostinger-style) + DNS A for label

---

## Phase G — Deploy experience (Railway feel)

### G1. Deploy methods
- [x] Upload ZIP → extract to docroot/app dir
- [x] Git clone / pull (URL + branch)
- [x] “Redeploy last” button (Git)

### G2. Environment
- [x] Env vars editor per project (encrypted at rest later)
- [x] Start command / build command fields for Node/Python/Go

### G3. Activity feed
- [x] Deployment history on project Deploy tab

---

## Phase H — WordPress-specific polish

- [ ] One-click WordPress on new or existing PHP project
- [ ] Auto use project MySQL credentials
- [ ] Post-install: show `/wp-admin` link
- [ ] Staging clone (Business/Pro only)
- [ ] Backup before major WP actions

---

## Phase I — Security & isolation

- [ ] Path jail in file manager + terminal
- [ ] CSRF on all mutations
- [ ] Rate-limit terminal and uploads
- [ ] No shared aaPanel login for customers
- [ ] Rotate aaPanel API key (was shared in chat)

---

## Phase J — Admin (later, as agreed)

- [ ] Admin: customers, invoices, manual pay confirm
- [ ] Admin: re-provision / fix failed aaPanel jobs
- [ ] Admin: view project server errors

---

## Suggested implementation order (one at a time)

| # | Task ID | Deliverable | Depends on |
|---|---------|-------------|------------|
| 1 | **A2+A3** | Projects-style dashboard + project page shell (tabs) | — |
| 2 | **C1+C3** | File manager (browse/upload/edit) for PHP path | A2 |
| 3 | **B2** | One-click WordPress install | C1 helpful |
| 4 | **E2** | DNS check + SSL when ready | — |
| 5 | **F2** | Database tab (list/create within plan) | — |
| 6 | **B3** | Node.js project type + start/stop | A2, D2 |
| 7 | **B4** | Python project type | B3 pattern |
| 8 | **B5** | Go project type | B3 pattern |
| 9 | **G1** | ZIP + Git deploy | C1 |
| 10 | **D1** | Terminal (plan-gated SSH) | I |
| 11 | **D2** | Logs viewer | — |
| 12 | **J** | Admin tools | — |

---

## Product rules (always)

1. **Customers never log into aaPanel** — only Armorbullet panel + FTP/SFTP if needed.  
2. **Plan paid for** controls FTP, SSL, DB count, disk, SSH, stacks.  
3. **External domains** use DNS A → our `server_ip`; change domain anytime.  
4. **WordPress** is a first-class deploy type on PHP, not a separate product forever.  
5. **Railway feel** = few clicks, clear status, one project page, no clutter.

---

## Notes for next session

Start with **Task 1: Project page shell + tabs** so File manager, WP, Terminal all hang on one nice UI.
