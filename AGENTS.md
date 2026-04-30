# Agent Notes

Build the smallest thing that keeps the flipbook page-targeted.

This package renders screenshot timelines for one specific Wayback Machine page URL. It reads captures through `odinns/laravel-wayback-machine`, renders raw Wayback replay URLs with Playwright, and writes PNG frames plus `manifest.json`.

It is not a crawler, mirror, or host export tool. Do not follow links, discover sibling pages, broaden to prefix or host scope, or add GIF/date-label output as a side quest. MP4 export exists only as explicit post-processing from an existing manifest.

Rules:

- Keep CDX queries exact-page by default and in command behavior.
- Let `laravel-wayback-machine` own CDX parsing, replay URL building, delay, retry, and Wayback mechanics.
- Keep this package focused on sampling, frame ordering, screenshot rendering, manifest output, and explicit MP4 export from an existing manifest.
- Frame direction changes output order and frame numbering. Sampling still happens from oldest to newest capture history.
- Keep filesystem output predictable: `manifest.json` and `frames/{frame-index}-{capture-timestamp}.png`.
- Keep defaults respectful: real delay, bounded all-frame runs, no pretend parallelism.
- Prefer plain DTOs and services over Laravel magic.
- Test sampling, exact target queries, direction, frame paths, manifest shape, renderer invocation, MP4 export behavior, and command guardrails.
- Written docs should be direct and concrete. No pitch-deck fog.
- Use "archived captures", "page timeline", "flipbook", and "historical browsing".
- Avoid "target", "recon", "crawl", "download all", and "mirror entire website" in docs and examples.

Before calling work done:

```bash
composer validate --strict
composer test:all
git diff --check
```
