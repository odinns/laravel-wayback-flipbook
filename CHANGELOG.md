# Changelog

## 1.0.0 - 2026-04-30

Initial stable release.

### Added

- Add exact-page Wayback flipbook generation.
- Add PNG screenshot rendering through bundled Playwright support.
- Add JSON manifests with page URL, direction, renderer settings, replay URLs, capture metadata, frame indexes, and screenshot paths.
- Add sampling modes for all captures, first capture per day, month, or year, unique digests, and latest capture per URL.
- Add `oldest-first` and `newest-first` frame directions.
- Add `wayback:flipbook` Artisan command with dry-run JSON output and guardrails for unbounded all-frame runs.
