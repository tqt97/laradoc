# Content Quality Design

## Intent

Make the Markdown publication safer to maintain and more trustworthy without adding dependencies or losing existing article URLs.

## Goals

- Remove duplicate article bodies while preserving old slugs with permanent redirects.
- Raise the minimum useful quality of the 30 shortest non-snippet Markdown articles.
- Replace unsupported “hơn 50 câu hỏi” claims with counts that match the files.
- Make new-post OG image metadata match the repository’s WebP assets.
- Add a deterministic content validator suitable for local use and CI.

## Non-goals

- No new reader-facing feature.
- No mass rewrite of all 364 documents.
- No deletion of old URLs without a redirect.
- No new Composer or npm dependency.

## Approach

Canonical documents remain in `prezet/content`; duplicate slugs are redirected in `routes/web.php` before the wildcard article route. The validator is a small pure support class exposed through `php artisan content:validate`, returning non-zero for errors and allowing warnings to be reported separately.

The short-article pass keeps the author’s topic and adds concrete, topic-specific sections rather than padding. Existing knowledge pages receive exact question counts in frontmatter descriptions.

## Acceptance criteria

- `php artisan content:validate` reports no errors for the repository content.
- Duplicate article files are absent from the indexed content and old URLs return 301 to their canonical URL.
- No generator-created OG image points to `.png` when the asset convention is `.webp`.
- The 30 selected short articles are at least reviewed and have a clear practical takeaway.
- `php artisan test` and `npm run build` are run; unrelated pre-existing failures are documented.
