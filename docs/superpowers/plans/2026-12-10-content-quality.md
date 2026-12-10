# Content Quality Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Improve Laradoc content quality, preserve duplicate URLs, and add a runnable content quality gate.

**Architecture:** Use a pure `ContentValidator` support class for Markdown checks and a thin Artisan command for CLI/CI use. Keep redirects in the existing route file and keep content edits in Markdown; do not add a database or dependency.

**Tech Stack:** Laravel 12, PHP 8.2+, PHPUnit, Blade/Markdown, existing Prezet index.

**Spec:** `docs/superpowers/specs/2026-12-10-content-quality-design.md`

## Global Constraints

- Preserve existing article URLs with permanent redirects.
- Do not add Composer or npm dependencies.
- Do not alter unrelated user changes.
- Validator must fail with a non-zero exit code on content errors.

## Review Focus

- A missing frontmatter field must be reported with the exact file path.
- A broken local OG image must be reported, while an external URL must not be treated as a local file.
- Duplicate titles/slugs must be deterministic and actionable.
- A duplicate old URL must redirect before the wildcard route.
- The 30 short articles must be improved without changing their subject or inventing production evidence.

### Task 1: Add the content validator

**Files:**
- Create: `app/Support/ContentValidator.php`
- Create: `app/Console/Commands/ValidateContent.php`
- Test: `tests/Unit/ContentValidatorTest.php`

- [x] Write failing tests for required frontmatter, missing local images, duplicate titles, and clean content.
- [x] Run the focused test and confirm it fails for the missing class.
- [x] Implement deterministic validation and CLI formatting/exit status.
- [x] Run the focused test and the validator against `prezet/content`.

### Task 2: Fix generated OG image metadata

**Files:**
- Modify: `app/Console/Commands/MakePost.php:104-118`
- Test: `tests/Unit/MakePostTest.php` if a stable command seam exists; otherwise validate the template through the content validator.

- [x] Change the generated extension from `.png` to `.webp`.
- [x] Verify no generated template points to `.png`.

### Task 3: Consolidate duplicate articles and preserve URLs

**Files:**
- Modify: `routes/web.php` before the wildcard route.
- Delete: duplicate Markdown files selected during inventory.

- [x] Add explicit 301 redirects from old slugs to canonical slugs.
- [x] Remove duplicate bodies and run `prezet:index`.
- [x] Verify old and canonical route behavior with route inspection or HTTP smoke.

### Task 4: Correct knowledge claims

**Files:**
- Modify: affected `prezet/content/knowledge/*.md` frontmatter descriptions.

- [x] Count actual question entries.
- [x] Replace unsupported “hơn 50” wording with accurate wording.
- [x] Run the validator and search for remaining unsupported claims.

### Task 5: Review and strengthen the 30 shortest articles

**Files:**
- Modify: 30 selected Markdown files under `prezet/content`.

- [x] Record the deterministic file list before edits.
- [x] Add only topic-specific context, one usable example, one boundary/trade-off, and a practical conclusion where missing.
- [x] Re-run word-count and validator checks; no placeholder text may remain.

### Task 6: Full verification

- [x] Run `php artisan content:validate`.
- [ ] Run `php artisan test` — blocked by the pre-existing shared Prezet test database and missing APP_KEY fixture; see handoff report.
- [x] Run `npm run build`.
- [x] Run `git diff --check` and inspect the full diff from scratch.
