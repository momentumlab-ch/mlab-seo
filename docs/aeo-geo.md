# AEO/GEO in 1.16.0

The extension focuses on useful, accessible content, consistent business identity and sources a person can verify. AEO/GEO labels do not imply a separate Google ranking system. No automatic AI citations, visibility scores or special AI schema are claimed. Google explicitly says llms.txt is not used to improve Search visibility or rankings.

## Workflow

1. Open **SEO → Content → Answers for AI search**, or **AEO & GEO** in a page's SEO box.
2. Review publication, noindex, snippet permissions and canonical ownership. These are saved settings, not a live indexing/firewall audit. The existing crawler access check remains a separate opt-in action and does not authenticate crawler IPs.
3. Answer visitors' actual questions. The optional **Answer & sources** Gutenberg block shows the answer and references publicly. The existing FAQ block remains available. There is no minimum word count for eligibility.
4. Add a review date only after checking facts. This is displayed for the answer and never automatically asserted for the entire page.
5. Measure search performance, qualified enquiries/bookings and AI referrals in your existing analytics. Referrals miss zero-click mentions and visits with missing origin data. No new tracking is installed.

## Optional Claude and OpenAI assistance (Pro)

Use the existing provider configuration at **Settings → AI writing**. Claude uses Anthropic's Messages API, OpenAI uses Chat Completions with JSON output. The OpenAI default is `gpt-6-luna`; a model saved in the settings wins over the default. Model availability and API billing depend on the provider account. A consumer subscription is separate from API access.

Generation sends only a bounded snapshot of saved title, language, text and existing references. It does not fetch reference pages or independently verify claims. A per-page checkbox makes the data transfer explicit in the editor. The administrator's existing provider consent, key and monthly allowance are also required.

Output is stored in `_mlab_seo_visibility_draft`, separate from public content and SEO fields. A user can load or discard it. Inserting answer/FAQ blocks is an explicit block-editor action; recommendations remain review notes. After insertion, edit and save/publish normally. The classic editor provides text for manual copying. No background jobs or provider calls run on page views.

Drafts record a hash of saved title/content. A changed saved page cannot use an old draft through the insertion UI; unsaved editor changes also block insertion. This is an editorial concurrency check, not an atomic publish transaction: always review the editor before saving. The saved AI draft remains until explicitly discarded or the post is deleted.

## Authenticated REST API

| Method | Route | Effect |
| --- | --- | --- |
| GET | `/wp-json/mlab-seo/v1/ai/visibility/{post_id}` | Read the current draft and whether saved title/content changed |
| POST | Same | Generate and save a draft using the configured provider |
| DELETE | Same | Discard the draft; public content is unchanged |

All methods require Pro and `edit_post` on a supported post type. WordPress cookie authentication requires a REST nonce; an external integration can use WordPress Application Passwords over HTTPS with a user limited to the necessary posts. These are WordPress REST endpoints, not a Claude.ai login or an MCP server. An external client must explicitly request generation and implement its own review UI. There is no publish or automatic-apply endpoint.

POST excludes private and password-protected posts and empty text. For drafts scheduled or awaiting publication, review confidentiality before sending. Page text can contain personal data: the plugin cannot infer whether every sentence is suitable for the chosen provider. Provider privacy terms, data residency and organisational consent remain account-specific.

## Security and performance

- Existing API-key encryption and administrator-only key management remain intact. Keys never enter browser configuration or the request log.
- Fixed HTTPS provider endpoints, no redirects, 45-second timeout, 64 KiB response limit, 2,000 output-token cap, 30,000 input-character hard cap including instructions/references.
- A database lease serialises all plugin AI requests and quota reservations across workers. It recovers expired leases with compare-and-delete. AEO/GEO generation has an additional 10-second cooldown; existing sequential translation batches are unaffected. Failed provider requests still consume the reserved allowance; character quotas are not a currency budget.
- Provider JSON is sanitised and bounded server-side. Sources must match existing supplied HTTP(S) URLs. Prompt instructions are treated as defence in depth, not validation. Text may still be inaccurate or misleading and needs human review.
- Answer schema is omitted for private, protected and noindex contexts, and extends the existing page node. Blocks must actually render in the page's main content; reusable blocks, external templates, conditional visibility and page-builder output are not resolved by these checks. Verify the live page when using such systems.
- Admin page lists use batches of 20; no full-site scans, embeddings, visitor tracking or new scheduled tasks. The answer block adds no front-end JavaScript. Front-end schema skips parsing posts without the new block.
- Uninstall removes AI drafts, cooldown and request-lock data unless the existing keep-data flag is set. Published answer/FAQ content follows WordPress content retention.

## Compatibility and verification

- PHP 8.0 / WordPress 6.5 series and PHP 8.3 / current WordPress tested in isolated WordPress Playground installations using SQLite; GitHub Actions repeats the matrix. Production MySQL and real API billing are not exercised by these tests.
- 49 integration assertions cover per-post permissions, Pro/consent, public schema consistency, unsafe output, both provider contracts, unchanged content/settings, stale drafts, quota/cooldown/lease behaviour, existing translation batches and provider failures. All PHP files are syntax-parsed by the target interpreter.
- Node tests cover editor consent, saved-content checks, stale drafts, safe FAQ insertion and double-click protection. Existing integrations (Insights, IndexNow, multilingual plugins, licences and updater) retain their settings and interfaces; no complete end-to-end audit of those external systems is claimed.
- New UI messages are available in English and German (including Swiss variants). Existing French/Italian translations are retained; new untranslated messages fall back to English.

Run locally with Node 22+:

```sh
node tests/visibility.test.cjs
npx @wp-playground/cli@3.1.72 run-blueprint --php=8.0 --wp=6.5 \
  --mount="$PWD:/wordpress/wp-content/plugins/mlab-seo" --blueprint=tests/blueprint.json
cat tests/*.result.json
```

Provider HTTP is mocked. No real keys or paid provider calls are required. Test/developer files remain excluded by `.distignore`.

## Primary references (checked 21 December 2026)

- [Google Search: optimizing for generative AI](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide)
- [OpenAI crawler purposes and permissions](https://developers.openai.com/api/docs/bots)
- [Anthropic model identifiers](https://platform.claude.com/docs/en/models/overview)
- [Claude subscription and API billing](https://support.claude.com/en/articles/9876003-why-is-claude-api-usage-billed-separately-from-my-paid-claude-plan)
