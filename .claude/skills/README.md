# Project skills

Third-party skills installed for this project (all MIT licensed; each folder keeps its LICENSE):

| Folder | Source | Use |
|---|---|---|
| `landing-page-design` | [elayadesign/ai-design-skills](https://github.com/elayadesign/ai-design-skills) | Homepage / landing page structure and visual rules. See `PROJECT_NOTES.md` for how it maps onto BoardUI. |
| `code-review-guide` | [awesome-skills/code-review-skill](https://github.com/awesome-skills/code-review-skill) | Code review checklists (renamed from `code-review-skill` to avoid clashing with the built-in `/code-review`). |
| `security-audit` | [cloudflare/security-audit-skill](https://github.com/cloudflare/security-audit-skill) | Source-first security audit method. |
| `seo-audit` | [seo-skills/seo-audit-skill](https://github.com/seo-skills/seo-audit-skill) | Runs the SEOmator CLI (`npm i -g @seomator/seo-audit`) against the live site; use `--format llm`. |
| `sast-*` | [utkusen/sast-skills](https://github.com/utkusen/sast-skills) | Per-class SAST checks (IDOR, XSS, SQLi, file upload, ...). The upstream orchestration `CLAUDE.md` is intentionally not installed; run `sast-analysis` and the individual checks on request. |

Not copied: the upstream `.hive/` agent protocol, `CLAUDE.md` / `AGENTS.md` orchestration files, HTML pages and demo media.
