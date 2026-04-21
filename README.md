# Human AI

Academic writing assistant — humanize/dehumanize AI text, cross-reference citations, parse Word templates, submit to plagiarism providers, draft proposals and project plans. All modules are gated by per-module licensing managed from an admin cPanel.

**Status**: all four phases shipped — foundation + all 7 feature modules.

---

## Requirements

- XAMPP (Apache + MySQL/MariaDB + PHP 8.1+)
- Composer (recommended; a built-in PSR-4 autoloader is used if Composer isn't installed)

## Install

1. **Place the project**: already at `C:\xampp\htdocs\humanAI`.

2. **Create `.env`** from the template:

   ```bash
   cp .env.example .env
   ```

   Defaults assume `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USERNAME=root`, empty password.
   **Check your XAMPP MySQL port** — if `netstat` shows `mysqld` on a non-standard port
   (e.g. 3311 on some XAMPP installs), update `DB_PORT` in `.env` to match. You can confirm with:

   ```bash
   "C:\\xampp\\mysql\\bin\\mysqladmin.exe" -u root -h 127.0.0.1 -P 3306 ping
   ```

3. **Create the database and import both schemas** (easiest — uses `.env` automatically):

   ```bash
   php bin/db_setup.php
   ```

   This creates the `humanai` database (if missing), then imports `sql/schema.sql` and
   `sql/phase5.sql`. It's safe to re-run — the schema files use `DROP TABLE IF EXISTS`
   and `CREATE TABLE IF NOT EXISTS` appropriately.

   Alternatively, via CLI:

   ```bash
   mysql -u root -P <port> < sql/schema.sql
   mysql -u root -P <port> humanai < sql/phase5.sql
   ```

4. **Install Composer dependencies** (recommended — needed for Phase 2+ features):

   ```bash
   composer install
   ```

   If you don't have Composer yet, Phase 1 still runs using the built-in autoloader.

5. **Create the admin user**:

   ```bash
   php bin/install.php admin@example.com Admin@123 "Administrator"
   ```

   This creates (or updates) the admin and grants all module licenses.

6. **Open the app**: http://localhost/humanAI/public/

   Sign in with the credentials you passed to `install.php`.

### Optional: clean URLs without `/public`

Point an Apache vhost `DocumentRoot` at `C:\xampp\htdocs\humanAI\public` and set `APP_URL` in `.env` to match. Alternatively the root `.htaccess` forwards traffic into `public/`.

## Modules

| Module | Path | Notes |
|---|---|---|
| Humanize | `/humanize` | LLM rewrite; tone + citations-per-paragraph (0–5); preserves headings |
| Dehumanize | `/dehumanize` | Rewrites into formal academic style **without altering the template format** |
| Citations | `/citations` | Live search across CrossRef, OpenAlex, Semantic Scholar; save inline citations per document |
| Template | `/templates` | Upload `.docx`, auto-detect Heading 1–9 + Title styles, preview full outline |
| Plagiarism | `/plagiarism` | Copyleaks adapter (API key) + Turnitin TCA adapter (institutional) |
| Proposal | `/proposals` | Structured sections: problem, objectives, methodology, scope, timeline, budget |
| Project Plan | `/project-plans` | Phases, WBS tasks, cost items; live total-cost computation |
| Literature Review | `/literature-reviews` | Topic → multi-source fetch (CrossRef + OpenAlex + S2) → LLM synthesis with up to 30 inline citations |
| Long-form Writer | `/manuscripts` | Outline-driven manuscript; each section stored separately so length is bounded only by storage |

### Admin cPanel (`/admin`)

- **Modules** — add/rename/toggle/remove any module. Toggling off hides the module and blocks license checks.
- **Licenses** — grant per-user or per-tenant, with optional expiry, plus status (active/suspended/expired).
- **Users** — per-user module matrix; tick to grant, untick to revoke.

`License::require('module_code')` gates every module route. Admins bypass license checks by design.

## Configuration

Open `.env` after copying from `.env.example` and fill in the keys you need:

```
LLM_PROVIDER=openai            # or anthropic
OPENAI_API_KEY=sk-...          # required by Humanize/Dehumanize
LLM_MODEL=gpt-4o-mini

CROSSREF_MAILTO=you@example.com      # raises CrossRef rate limit (free)
OPENALEX_MAILTO=you@example.com      # raises OpenAlex rate limit (free)

PLAGIARISM_PROVIDER=copyleaks        # default provider used by submissions
COPYLEAKS_EMAIL=...
COPYLEAKS_API_KEY=...
```

### Turnitin note

Turnitin does not offer a public API to individual developers. The `TURNITIN_TCA_*` settings target the **Turnitin Core API**, available only to institutions under contract. The plagiarism module will ship with a Copyleaks adapter that works with a personal/business account, plus a TCA adapter stub you can enable once you have institutional credentials.

## Project layout

```
humanAI/
  bin/install.php            CLI: create admin + grant licenses
  config/config.php          Config resolver (reads .env)
  public/                    Web root
    index.php                Front controller
    .htaccess                URL rewriting
    assets/                  CSS, JS
  sql/schema.sql             Schema + module seeds
  src/
    Core/                    Framework primitives
    Modules/
      Admin/                 cPanel (dashboard/modules/licenses/users)
      Auth/                  login/register/logout
      Citations/             search + save (CrossRef/OpenAlex/S2)
      Home/                  landing + user dashboard
      Humanize/              Humanize + Dehumanize
      Plagiarism/            submit for plagiarism check
      ProjectPlan/           phases, tasks, costing
      Proposal/              proposal sections
      Template/              .docx upload + parse
    Support/
      Citations/             CrossRef, OpenAlex, SemanticScholar adapters
      Plagiarism/            Provider interface + Copyleaks/Turnitin adapters
      DocxParser.php         zip+XML parser (no PHPWord required)
      LlmClient.php          OpenAI / Anthropic
      Http.php               minimal cURL wrapper
    routes.php               Route table
  storage/uploads/           User uploads (Word templates, etc.)
  storage/logs/              Log files
  views/                     PHP templates
  .env.example
```

## Benchmarking & strategy

- `bin/benchmark.php` — reproducible latency + "AI-looking vs human-looking" heuristic benchmark of the humanize/dehumanize pipeline. Output is CSV to `storage/logs/`.
- `docs/benchmark_vs_competitors.md` — feature matrix vs Writeless AI and Clever AI, with instructions for running a real head-to-head.
- `docs/go_to_market.md` — 12-month plan to get to top-rated in the market.

## Security notes

- Change the default admin password immediately.
- Keep `APP_DEBUG=false` in production.
- `.env` is gitignored; don't commit credentials.
- CSRF tokens are enforced on all POST/PUT/PATCH/DELETE.
- Passwords are stored using bcrypt (`PASSWORD_BCRYPT`).
