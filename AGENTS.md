# Berlioz Doc Parser

`berlioz/doc-parser` is a standalone PHP library that turns files from a Flysystem source into navigable
documentation. The [README](README.md) describes the public API; [CONTRIBUTING.md](CONTRIBUTING.md) covers
coding style, Conventional Commits, PRs against `main`, and the `[Unreleased]` changelog.

## Generation pipeline

- `src/DocGenerator.php` lists source files and tries registered parsers in ascending priority order.
  A parser can match by extension or MIME type. Files that no parser handles become `RawFile` objects.
- `src/Parser/` contains the Markdown and reStructuredText adapters. Their third-party parser packages are
  optional for consumers; a caller registers the parsers it needs. `DoctrineRst` replaces the deprecated
  `reStructuredText` adapter.
- The default treatments run on the assembled `Documentation`. `PathTreatment` resolves links to the output
  paths; `TitleTreatment` extracts page metadata. `PageSummaryTreatment` assigns heading IDs and builds the
  page outline; `DocSummaryTreatment` builds the documentation-wide navigation. `AnchorTreatment` must run
  after heading IDs exist so it can resolve GitHub-style fragments against the target page.

## Contracts to check when editing

- **Paths and links:** `getFilename()` is the source filename (`guide/setup.md`). `Page::getPath()` is the
  decoded public path (`guide/setup` or a custom slug). Look up source links by filename and generated links
  by public path. Apply URL encoding at the HTML boundary. Check relative links and fragments across pages.
- **Navigation:** `Documentation::handle()` also updates the active summary entry when it finds a page.
  Use `FileSet::findByPath()` when a lookup should leave navigation unchanged. `DocIntegrity` is the entry
  point for checking links and media in generated pages.
- **Cache:** `DocCacheGenerator` stores serialized documentation separately from file contents. Restoring it
  attaches lazy stream providers; a metadata lookup should not read file bodies from storage. When changing
  serialized fields, account for existing caches and verify a save/restore round trip including content.

## Tests and compatibility

Keep changes compatible with PHP `^8.1` and the dependency ranges in `composer.json`. Tests live under `tests/`;
`tests/_test/` contains the sample documentation. Put treatment-specific cases in `tests/Treatment/` and use the
full generator when the result depends on the order of multiple treatments.

Run `vendor/bin/phpunit` from the root (PHPUnit 9.6, configured in `phpunit.xml.dist`). The
[GitHub Actions workflow](.github/workflows/tests.yml) exercises PHP 8.1–8.5 with lowest and stable dependencies.
