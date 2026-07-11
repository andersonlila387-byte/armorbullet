# Armorbullet Host — Public readiness documentation

**Last updated:** 2026-07-11  
**Codebase:** `C:\xampp\htdocs\hosting`  
**Purpose:** What is built, what is not, and what must be done before public launch.

---

## Part A — OpenClaw usage limits (aaPanel)

OpenClaw is **separate** from this hosting product (optional AI agent on your aaPanel server).

| Layer | Limit? | Notes |
|-------|--------|--------|
| **OpenClaw software** | **No hard “usage cap” from OpenClaw itself** | Self-hosted; you run it as long as the server runs |
| **LLM provider** (OpenAI, Claude, Gemini, etc.) | **Yes — pay-as-you-go + rate limits** | Tokens, monthly spend caps, RPM/TPM limits on the **model API** |
| **Server resources** | **Yes** | CPU, RAM, disk, Docker — heavy automation can saturate the VPS |
| **Social platforms** | **Yes** | Twitter/X, Meta, Telegram, etc. have API rate limits and ToS rules |
| **aaPanel / Docker** | Soft | One OpenClaw instance is fine; many agents need more RAM |

### For AI social media + customer support

| Use case | Feasible? | Reality |
|----------|-----------|---------|
| Customer support (ticket drafts, FAQs, WhatsApp/Telegram bot) | Yes | Needs model API keys + human handoff + logging |
| Social media posting / replies | Yes, carefully | Platform APIs + ToS; risk of spam bans if unattended |
| “Unlimited free AI” | **No** | Models cost money; free tiers are tiny |

**Bottom line:** OpenClaw has **no artificial product limit** like “100 messages/week,” but **you always pay** (or hit free-tier ceilings) on the **AI model** and you are limited by **server + platform rules**. For production support/social, budget model spend and put guardrails (approval queues, rate limits, no auto-post without review if brand risk is high).

---

## Part B — What we have added (done)

### B1. Customer account shell
- [x] Login / signup / password reset
- [x] Account sidebar, theme (light/dark), breadcrumbs
- [x] Notifications page + **header notification dropdown** (bell, badge, mark read)
- [x] Cart (session) + cart drawer hooks
- [x] Checkout → invoice flow (basic)

### B2. Hosting & server automation (aaPanel)
- [x] aaPanel API client (`includes/aapanel.php`)
- [x] Site provision (PHP version resolve, path, FTP, DB, SSL attempt)
- [x] Plan entitlements (disk, sites, DBs, FTP, SSL, SSH)
- [x] Hosting list, DNS A-record guide, change domain
- [x] Server IP for external DNS

### B3. Panel roadmap T1–T12
| ID | Feature | Status |
|----|---------|--------|
| T1 | Railway-style project page (Node/Python/Go) | Done |
| T2 | File manager + expiring `/panel/fm?t=` | Done |
| T3 | WordPress one-click + auto-login (Hostinger-style) | Done |
| T4 | DNS check + free SSL when ready | Done |
| T5 | Databases (plan slots) + subdomains → folder | Done |
| T6 | Node.js stack (scaffold, env, build, start/stop, logs) | Done |
| T7 | Python stack (venv, same pattern) | Done |
| T8 | Go stack (build binary / upload `app`) | Done |
| T9 | ZIP + Git deploy + history | Done |
| T10 | Logs (app / access / error / combined) | Done |
| T11 | SSH info + jailed console (plan-gated) | Done |
| T12 | Admin: dashboard, customers, services, re-provision, invoices, plans | Done |

### B4. Payments (code present)
- [x] Manual / bank
- [x] Paystack, Flutterwave, Stripe (start + callbacks)
- [x] **NOWPayments**, **Paymento**, **FlowWithLit** (start + callbacks) — secrets server-side only
- [x] Customer payment methods page does **not** show API keys
- [x] Invoice line items in table form; invoice list is tabular

### B5. Marketing / legal site
- [x] Landing, pricing strip from plans DB
- [x] Legal pages (terms, privacy, refund, SLA, etc.)

### B6. Domains (partial)
- [x] Domains UI sections, NameSilo hooks (optional)
- [x] Domain search API scaffolding

---

## Part C — What we have **not** fully added / not production-finished

### C1. Configuration still incomplete (blocks real money / email)
| Item | Status |
|------|--------|
| Live SMTP mailer | PHPMailer + full templates built — fill `mail.smtp_*` for real delivery |
| Payment gateways **enabled + keys** | Code exists; most `enabled => false` until you add keys |
| FlowWithLit `base_url` | Must match **your** FlowWithLit API |
| NameSilo live key | Optional; empty = domain buy may be mock/offline |
| `app_url` | Still often `http://localhost/hosting` on local |
| `env` | Should be `production` on live |
| CSRF / session secrets | Change from dev defaults |

### C2. Product gaps (nice / needed for Hostinger-level)
| Gap | Notes |
|-----|--------|
| Auto reverse-proxy domain → Node/Python/Go port | Manual aaPanel proxy today |
| Full WebSocket SSH terminal | Only jailed one-shot commands |
| phpMyAdmin one-click SSO | Not built |
| Multi-website per plan (true multi-site UI) | Entitlements exist; UI is mainly 1 site per service |
| Domain registration end-to-end live | Depends on NameSilo keys + DNS automation polish |
| Email hosting (real mailboxes) | UI stubs / section pages — not full mail stack product |
| VPS product | Nav exists; not a full VPS product |
| Backups restore UI | Placeholder section |
| Customer 2FA | Not built |
| Abuse / suspension workflow | Partial / legal text only |
| Admin payment gateway UI | Keys still in `config.php` (safer than customer UI, but no admin form yet) |
| Automated tests / CI | Not set up |
| Production HTTPS for panel itself | Depends on your domain + SSL on the PHP app host |

### C3. Security hygiene (do before public)
| Issue | Action |
|-------|--------|
| aaPanel API key was used in local `config.php` | **Rotate key** in aaPanel if it was ever shared in chat/logs |
| API key IP whitelist | Only your app server IP |
| Debug / tools under `tools/` | Block or remove on production web root |
| `verify_ssl => false` for aaPanel | Prefer true with valid cert in production |
| Rate limiting on login / pay / domain search | Not hardened |
| Secrets in git | Ensure `config.php` is **not** committed; use `config.sample.php` |

### C4. OpenClaw vs Armorbullet
| | Armorbullet Host | OpenClaw |
|--|------------------|----------|
| Role | Customer hosting panel | Your personal/server AI agent |
| Built into this repo | Yes | No (aaPanel Docker / install) |
| For customer social media automation product | Not built as a product feature | You can run OpenClaw for **your** ops/support |

---

## Part D — Checklist to make the site **100% public-ready**

### D1. Must-do (launch blockers)

1. **Deploy on production host** (not only XAMPP)
   - Point domain (e.g. `armorbullet.host`) at app + HTTPS
   - Set `app_url`, `env => production`, strong `csrf_key` / session name

2. **Database**
   - Import/migrate schema + seed plans + gateways
   - Production DB user (not root with empty password)

3. **aaPanel**
   - Confirm API URL, **new** API key, IP whitelist
   - PHP versions installed (81/82/84)
   - Test: create site, DB, FTP, SSL once end-to-end

4. **Mail (PHPMailer + templates — code ready)**
   - Set `mail.smtp_host`, `smtp_user`, `smtp_pass` in `config/config.php`
   - Test: `php tools/test_mail.php you@email.com all`
   - Flows: welcome, login alert, password reset/changed, invoice, receipt, manual pay, service active, WordPress ready

5. **Payments (at least 1–2 live rails)**
   - Enable + keys: e.g. Paystack/Flutterwave **or** Stripe **or** NOWPayments/Paymento
   - Set webhook/IPN URLs to public HTTPS callbacks
   - Test: unpaid invoice → pay → status paid → provision runs

6. **Smoke test customer journey**
   - Signup → add plan → checkout → pay → hosting appears → DNS → SSL → files → optional WP
   - App stack: Node scaffold → start (if you sell it day one)

7. **Legal / support**
   - Real support email inbox monitored
   - Terms/privacy match real company entity & refund practice

8. **Hardening**
   - Disable directory listing; protect `/tools`, `/admin` (strong admin password)
   - Backups of DB + `/www/wwwroot` policy

### D2. Should-do (week 1 after soft launch)

9. Auto nginx reverse-proxy for app ports (Node/Python/Go)  
10. Admin UI for gateway enable + non-secret settings (keys still env/config)  
11. Domain purchase live path if you sell domains  
12. Monitoring (uptime, disk, aaPanel API errors)  
13. Rate limits + CAPTCHA on signup/login if abused  

### D3. Later / optional

14. OpenClaw for **internal** support triage (not exposed as free unlimited AI to all customers without billing)  
15. phpMyAdmin SSO  
16. Real email product  
17. Staging clones, automated backups restore  

---

## Part E — Quick “is it public yet?” scorecard

| Area | Ready? |
|------|--------|
| Panel UI / features (T1–T12) | **~90% product code** |
| Production config (mail, pay, HTTPS, secrets) | **~20–40% until you fill keys** |
| Payment live money | **No** until gateways enabled + webhooks tested |
| Hosting provision live | **Yes if aaPanel API tested** |
| Domains auto-register | **Partial** |
| Email product | **No** |
| Security pass | **Needs rotation + hardening** |

**Honest summary:**  
The **application feature set** for a Hostinger-like control panel is largely **built**. The site is **not 100% public-ready** until production config, live payments, mail, HTTPS, and a full paid→provision smoke test are done. That is mostly **ops/config**, not missing T1–T12 UI.

---

## Part F — File map (high level)

| Path | Role |
|------|------|
| `account/*` | Customer panel pages |
| `panel/*` | File manager, WordPress (outside account chrome) |
| `admin/*` | Plans, customers, services, invoices |
| `api/*` | Cart, files, payment callbacks |
| `includes/*` | aaPanel, payments, WP, stacks, deploy, logs, terminal |
| `config/config.php` | **Secrets — production only, not public** |
| `docs/PANEL_TASKS.md` | T1–T12 checklist |
| `docs/PUBLIC_READINESS.md` | This document |

---

## Part G — If you return next week (priority order)

1. Rotate aaPanel API key + production `config.php`  
2. SMTP working  
3. One live payment gateway + one successful paid invoice  
4. One full host provision + DNS + SSL + WP  
5. Soft launch limited users  
6. Then polish reverse-proxy + domains  

---

*Generated for handoff when AI session limits reset. Re-read this file first in a new chat.*
