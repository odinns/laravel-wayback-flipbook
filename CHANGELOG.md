# Changelog

## 1.1.0 - 2026-04-30

### Added

- Add `wayback:flipbook:export` to build MP4 files from an existing manifest and PNG frames.
- Add ffmpeg encoding with manifest-order frame input, overwrite protection, configurable FPS, and temp-file cleanup.
- Add command progress output for capture fetching, frame rendering, manifest writing, and MP4 export.

### Changed

- Use raw Wayback replay URLs by default so screenshots do not include the Wayback banner.
- Read screenshot viewport, timeout, and Wayback delay defaults from package config, with command options still overriding config per run.
- Document MP4 export as explicit post-processing and warn about full-page captures with mixed frame heights.

## 1.0.1 - 2026-04-30

### Fixed

- Use the configured Wayback Machine user agent for real CDX requests.
- Keep limited flipbook runs to one bounded CDX page.
- Add Testbench CLI configuration so the command can be run from the package repo.

## 1.0.0 - 2026-04-30

Initial stable release.

### Added

- Add exact-page Wayback flipbook generation.
- Add PNG screenshot rendering through bundled Playwright support.
- Add JSON manifests with page URL, direction, renderer settings, replay URLs, capture metadata, frame indexes, and screenshot paths.
- Add sampling modes for all captures, first capture per day, month, or year, unique digests, and latest capture per URL.
- Add `oldest-first` and `newest-first` frame directions.
- Add `wayback:flipbook` Artisan command with dry-run JSON output and guardrails for unbounded all-frame runs.
