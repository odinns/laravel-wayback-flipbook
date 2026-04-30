# Contributing

Keep changes small and tied to one clear behavior.

Before opening a pull request:

```bash
composer validate --strict
composer test:all
git diff --check
```

Use Playwright only for rendering screenshots. CDX access, replay URL building, retry behavior, and delay handling belong in `odinns/laravel-wayback-machine`.

Do not broaden the package into a crawler, mirror, or site export tool. This package renders one page through time. That boundary is the point.
