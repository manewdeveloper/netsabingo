# NetSa Bingo Platform Documentation

Last updated: November 21, 2025  
Scope: Full stack coverage for the public (`netsabingo/`) site, the admin portal (`netsabingo/admin/`), background services, and shared infrastructure used by both customers and internal clients.

---

## 1. Platform Overview
- **Product**: NetSa Bingo – an online Ethiopian bingo platform with real-money stakes, card selection, TeleBirr/CBE Birr payments, referrals, and Telegram bot integrations.
- **Stack**: PHP 8.x (running via XAMPP), MySQL/MariaDB, vanilla HTML/CSS/JS, Font Awesome, Google Fonts, Python 3 for Telegram integrations.
- **Hosting**: Apache with `.htaccess` routing, maintenance toggles (`maintenance.php`, `config/maintenance_check.php`), and XAMPP-compatible CLI scripts.
- **Security**: Session-based auth (`login.php`), role checks (`hasRole`), OTP flow, Telegram OAuth fallback, CSP headers on sensitive admin pages, maintenance lockouts, and `access-denial.php` fallback.

## 2. Environment & Dependencies
- **Configuration**: `config/database.php` (connection helpers), `config/website_settings.php`, `config/payment_handler.php`, `config/telegram_auth.php`, `config/otp_system.php`.
- **Activity tracking**: `config/activity_tracker.php` auto-logs every page via `ActivityTracker`, writing to `user_activities` with risk scoring, IP/device metadata, and session correlation.
- **Game services**: `config/game_functions.php`, `config/game_manager.php`, `config/game_logic.php`, `config/timer_system.php`, `config/card_functions.php`, `config/pregenerated_card_functions.php`.
- **Payments**: TeleBirr/CBE handlers (`config/telebirr_direct_payment.php`, `config/realtime_telebirr_check.php`), wallet helpers in `config/payment_handler.php`.
- **Telegram**: PHP bot (`telegram_bot.php`), Python async worker (`telegram_bot_python/` with `database.py`, `bot.py`, etc.), webhook setup scripts in `config/setup_telegram*.php`.

## 3. Directory Map (High-Level)

| Path | Purpose |
| --- | --- |
| `/index.php` | Root redirect that routes authenticated users to `home` and guests to `login`. |
| `/home.php`, `/game.php`, `/select-card.php`, `/confirm-card.php`, `/betamount.php` | Core gameplay flow: lobby/home, bet selection, card selection, confirmation, real-time play. |
| `/wallet.php`, `/deposit_form.php`, `/deposit_handler.php`, `/verify_transaction.php` | Wallet UI + payment initiation/verification. |
| `/profile*.php`, `/history*.php`, `/leaderboard.php`, `/referrals*.php`, `/contact.php`, `/help.php`, `/howtoplay.php` | Account management, stats, marketing pages, referral center, support. |
| `/errors.php`, `/500.php`, `/404.php`, `/maintenance.php` | User-friendly error and maintenance states. |
| `/config/` | Shared service layer: database access, timers, OTP, payments, Telegram, card generation, cron helpers. |
| `/includes/leaderboard_functions.php` | `LeaderboardManager` service used by client + admin to track points, ranks, achievements. |
| `/api/`, `/cron/`, `/sysadmin/`, `/moderator/` | JSON endpoints, scheduled jobs, privileged tools. (See section 6.) |
| `/telegram_bot_python/`, `/telegram_bot_admin/` | Python bot plus admin tooling. |
| `/admin/` | Admin portal with dashboards, analytics, finance, user/game management. |
| `/docs/` | Operational runbooks for hosting, database config, Plesk support. |

## 4. Client-Facing Application (`netsabingo/`)

### 4.1 Entry, Authentication & Onboarding
| File | Description |
| --- | --- |
| `index.php` | Redirects to `home` if `isLoggedIn()` or `login` if not, after loading DB + maintenance checks. |
| `login.php` | Handles login, registration with OTP (`config/otp_system.php`), Telegram auth (`config/telegram_auth.php`), referral capture, and delegates to `trackLogin`. |
| `otp_verification.php` | Standalone OTP flow for previously initiated registrations or phone verification. |
| `verify_transaction.php` | Post-payment verification to reconcile TeleBirr responses before crediting wallets. |
| `logout.php` | Ends the session and logs the logout event. |

### 4.2 Gameplay Flow
| File | Description |
| --- | --- |
| `betamount.php` | Lets players choose stake levels, sets `$_SESSION['current_game']` (stake, possible win, timer seed). |
| `select-card.php` | Requires auth; fetches timer info, card availability (`getAllSelectedNumbers`), handles AJAX actions for selecting, clearing, confirming card numbers, and seeds confirmation timers. |
| `confirm-card.php` | Final review screen; persists card selection (`confirm_card_functions.php`), deducts stake hold, shows countdown to auto-confirmation, handles fallback states. |
| `game.php` | Loads `game_manager.php`, `game_logic.php`, ensures session state, pulls wallet balance, initializes `initializeGameState`, logs history entries, creates stake transactions, and renders live board UI + number calling. |
| `display-card.php` | Shows a read-only card layout, typically linked from history. |
| `history.php` & `history-new.php` | List past games, stakes, results, prize payouts with filters and pagination. |
| `leaderboard.php` | Uses `LeaderboardManager` to display daily/weekly/monthly/all-time standings with achievements. |
| `test_debug.php`, `test_betamount.php`, `debug-select-card.php`, `debug-betamount.php`, `test_debug.php` | Non-production diagnostic variants for QA. |

### 4.3 Wallet, Payments & Transactions
| File | Description |
| --- | --- |
| `wallet.php` | Shows balances (`getUserWallet`), handles simple deposit/withdraw UI, posts to server for TeleBirr/CBE flows, displays transaction history and success/error banners. |
| `deposit_form.php` | Collects detailed deposit inputs (payment channel, amount) before redirecting to processor. |
| `deposit_handler.php` | Server-side handler that calls TeleBirr APIs, persists pending transactions, and returns redirect instructions. |
| `verify_transaction.php` | Confirms transaction status, updates wallets, and logs activities. |
| `wallet.php` & `history.php` | Provide structured data for transaction logs & export. |

### 4.4 Accounts, Referrals, Content
| File | Description |
| --- | --- |
| `profile.php`, `profile-new.php` | Display/update user info, avatars, security settings, device history, and integration hooks (Telegram link, phone verification). |
| `my-referrals.php`, `referral-new.php`, `referrals.php` | Referral center (codes, invite links, stats, payout tracking). |
| `help.php`, `contact.php`, `howtoplay.php`, `history-new.php` | Static/interactive marketing + support content with SEO meta tags. |
| `leaderboard.php`, `home.php`, `history.php` | Feature-rich landing experiences with social proof, promo banners, and CTA cards. |
| `errors.php`, `network-error.php`, `access-denial.php`, `maintenance.php`, `error_page_template.php`, `500.php`, `404.php` | Centralized templates for outages and permission errors. |

## 5. Admin Portal (`netsabingo/admin/`)

All admin pages require `isLoggedIn()` and `hasRole('admin')` (or higher) and load `config/activity_tracker.php`.

### 5.1 Dashboards & Operations
| File | Description |
| --- | --- |
| `dashboard.php` | Aggregates KPIs (users, games, revenue, cards, active players) and recent activity streams via helper functions using `transactions`, `confirmed_cards`, `user_activities`. |
| `maintenance.php` | Toggles maintenance windows, edits announcement copy, logs to `maintenance.log`. |
| `system_status.php`, `final_status.php`, `manual_verify.php` | Ops utilities for quick health checks and manual overrides. |
| `backup.php` | Creates on-demand backups, interacts with `/backups/`. |

### 5.2 User & Wallet Management
| File | Description |
| --- | --- |
| `users.php` | CRUD for users (create/update/delete/ban/reset MFA), AJAX responses in JSON, CSP headers to restrict script sources. |
| `wallets.php` | View/search wallets, approve manual adjustments, inspect transaction traces. |
| `manual_deposit_approval.php`, `manual_verify.php` | Manual review flows for TeleBirr/CBE transactions that failed automation. |

### 5.3 Game Management
| File | Description |
| --- | --- |
| `games.php`, `game-settings.php`, `game-states.php`, `game-timer.php`, `game-players.php` | CRUD + status controls for games, timers, player rosters, automation toggles. |
| `cards.php`, `view_card.php`, `card_statistics.php`, `card-history.php`, `card-confirmations.php`, `generated-cards.php` | Manage card inventory, preview numbers, audit confirmations, generate new card sets. |
| `game-history.php`, `game-analytics.php`, `analytics.php`, `user-analytics.php`, `analytics-simple.php`, `test-analytics.php` | Analytical dashboards over games, user cohorts, revenue, retention. |

### 5.4 Finance & Reporting
| File | Description |
| --- | --- |
| `transactions.php`, `financial-reports.php`, `custom-reports.php`, `reports/` templates | Exportable financial statements, filtering by type/user/date, CSV/PDF generation. |
| `fees.php`, `fees_test.php`, `add_game_id_to_fees.php` | Configure platform fees per game type, preview fee impacts. |

### 5.5 Support & Content
| File | Description |
| --- | --- |
| `support.php`, `faq.php`, `documentation.php` | Internal knowledge base, ticket triage, FAQ editing. |
| `user-activities.php`, `user-analytics.php` | Investigate suspicious behavior, view activity timelines with risk scores. |

## 6. Shared Services & Background Jobs

### 6.1 Config Layer (`config/`)
- `database.php`, `database_functions.php`: MySQL connection pooling, helper wrappers, secure prepared statements.
- `activity_tracker.php`, `activity_integration_examples.php`, `activity_logging_examples.php`: Tracking service and usage samples.
- `game_manager.php`, `game_functions.php`, `game_logic.php`, `timer_system.php`, `mark_number.php`: Game lifecycle, state persistence, number calling, timer enforcement.
- `confirm_card_functions.php`, `card_functions.php`, `pregenerated_card_functions.php`, `get_bingo_card.php`, `generate_pregenerated_cards.php`: Card provisioning, validation, storage.
- `otp_system.php`: OTP generation, throttling, verification, and storage.
- `payment_handler.php`, `telebirr_direct_payment.php`, `realtime_telebirr_check.php`: Payment orchestration.
- `referral_helper.php`: Referral tracking, bonus calculation.
- `website_settings.php`: Feature flags, global constants (e.g., default points, bonus amounts).
- `setup_telegram.php`, `setup_telegram_webhook.php`: CLI helpers for bot setup.
- `timer_system.php`, `game_logic.php`: Timer calculations and real-time state machine support.

### 6.2 APIs & Cron
- `/api/`: REST-style PHP endpoints (JSON) for async operations used by JS front-ends or Telegram bots. Examples include card status, wallet updates, marketing data pushes.
- `/cron/`: Scheduled scripts for payouts, leaderboard recalculations, wallet reconciliations, TeleBirr polling, backups (e.g., `backup_cron.php`).
- `/moderator/`, `/sysadmin/`, `/voices/`: Role-specific tooling (moderation, infrastructure tasks, voice assets for brand).

### 6.3 Telegram Bots
- `telegram_bot.php`: PHP webhook handler bridging Telegram events with the PHP stack.
- `telegram_bot_python/`: Async Python bot using `mysql.connector.pooling` (`database.py`) to register Telegram users, grant welcome bonuses, fetch balances, log transactions, open support tickets.
- `telegram_bot_admin/`: Admin-only scripts for bot management and messaging.

### 6.4 Database & Seed Utilities
- `/database/`: SQL snapshots, migrations, helper scripts (`create_complete_sql.php`, `seed_data.php`, `reset.php`, `import_backup.php`, `clean_import.php`, `fix_import.php`, `check_tables.php`, `test_db_connection.php`).
- `export_data.php`, `import.php`, `import_backup.php`, `clean_import.php`: Data portability and sanitization.

## 7. Data Flow & Dependencies
1. **Auth**: `login.php` → `config/database.php` for credential checks → `ActivityTracker::trackLogin` → session seeds role → `redirectByRole`.
2. **Game session**: `betamount.php` seeds `$_SESSION['current_game']` → `select-card.php` ensures timer and card selection → `confirm-card.php` finalizes selection and charges wallet → `game.php` loads `configureGameState`, logs `game_history`, writes transactions via `createTransaction`.
3. **Wallet operations**: `wallet.php` → `payment_handler.php` (init) → `telebirr_direct_payment.php`/`realtime_telebirr_check.php` (processor) → `verify_transaction.php` (callback) → `transactions` table + `wallets` update + `ActivityTracker`.
4. **Leaderboard sync**: Any game completion triggers `LeaderboardManager::updatePlayerScore` (`includes/leaderboard_functions.php`) to update period tables, achievements, top player caches.
5. **Admin oversight**: Pages in `/admin/` call shared config helpers; analytics dashboards query aggregated tables (games, confirmed_cards, transactions, user_activities).
6. **Telegram bot**: `telegram_bot_python/database.py` uses pooled connections to read/write `users`, `wallets`, `transactions`, `support_tickets`, aligning referral codes and welcome bonuses with the PHP site.

## 8. Operational Notes
- **Maintenance toggle**: `maintenance.php` writes to `maintenance.log` and toggles feature flags read by `config/maintenance_check.php`.
- **Emergency shutdown**: `emergency_shutdown.log` + `maintenance.php` coordinate global blocks.
- **Backups**: Manual (`admin/backup.php`), scripted (`cron/backup_cron.php`), plus SQL exporters in `/database/`.
- **Error handling**: Unexpected errors funnel to `errors.php` or `500.php`, with `error_page_template.php` providing UI.
- **Security**: CSP headers in admin, header guards (`X-Content-Type-Options`, `X-Frame-Options`) in gameplay pages, OTP throttling, risk scoring in activity tracker, manual ban toggles in admin `users.php`.

## 9. Getting Started (Local)
1. **Prerequisites**: PHP 8.x, Composer (if you add vendor deps), MySQL 5.7+/8.0, Node (optional for assets), Python 3.10+ for Telegram bot.
2. **Configure DB**: Copy `.env` or update constants in `config/database.php`. Run `database/create_complete_sql.php` or import `config/bingowebsite.sql`.
3. **Seeds**: Execute `database/seed_data.php` for default games/cards, then run `config/generate_pregenerated_cards.php`.
4. **Set file permissions**: Ensure `/backups/`, `/assets/`, and logs are writable by Apache.
5. **Configure Telegram**: Run `php config/setup_telegram.php` and `setup_telegram_webhook.php` with your bot token, then start the Python worker (`python telegram_bot_python/bot.py`).
6. **Cron jobs**: Hook `/cron/*.php` scripts to your scheduler (Windows Task Scheduler or Linux cron) for payouts, backups, TeleBirr polling.
7. **Testing**: Use `test_*` scripts for bet amounts, analytics, and debugging; ensure `config/activity_tracker.php` is included to log QA traffic separately if needed.

## 10. Maintenance Checklist
- Review `maintenance.log` and `emergency_shutdown.log` after each deployment.
- Monitor `user_activities` for high `risk_score` entries surfaced in `admin/user-activities.php`.
- Recalculate leaderboards via `includes/leaderboard_functions.php` batch functions (expose via cron if volume increases).
- Keep `docs/*.md` (Plesk, PHP upgrades) updated when hosting changes occur.
- Track TeleBirr API changes in `config/telebirr_direct_payment.php` and `config/realtime_telebirr_check.php`.

---

For detailed implementation references, open the corresponding file listed above or search the repository with `ctrl+p` / `rg`. This document is intended as the living map for NetSa Bingo’s client, admin, and supporting services. Update it whenever new modules or pages are introduced.

