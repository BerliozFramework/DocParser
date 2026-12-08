# Contributing to Berlioz Doc Parser

Report bugs, suggest features and submit pull requests to
[BerliozFramework/DocParser](https://github.com/BerliozFramework/DocParser).
For vulnerabilities, use the private channel in [SECURITY.md](SECURITY.md).
The [Code of Conduct](CODE_OF_CONDUCT.md) applies to all project discussions.

## Opening an issue

Check existing issues first. Use the bug report or feature request form and describe one problem per issue.
Give it a descriptive title such as “Relative links lose their query string”.
Reserve Conventional Commits prefixes for pull requests and commits.

For bugs, include the Doc Parser and PHP versions, steps to reproduce, and the expected and actual results.
A rendering bug is easiest to investigate with a short source document, the parser used and the resulting HTML.
For a storage or cache issue, include the Flysystem adapter and the sequence of reads and writes instead.
For a feature request, explain the use case, the proposed behavior and any alternatives.

## Development setup

Fork and clone the repository. Create a topic branch from `main`, for example `fix/preserve-query-string`.
Use PHP `^8.1` with `mbstring`, Composer 2 and the extensions required by the development dependencies.
Install dependencies and run the PHPUnit 9.6 suite from the repository root:

```sh
composer install
vendor/bin/phpunit
```

The Markdown fixtures use YAML front matter. The default CommonMark converter needs either the PHP `yaml`
extension or the `symfony/yaml` package to read it. If PHPUnit reports a missing YAML reader, enable the
extension in the PHP CLI environment used for the tests.

To run a focused test while developing:

```sh
vendor/bin/phpunit tests/Treatment/AnchorTreatmentTest.php
```

## Preparing a change

- Follow PSR-12 and the surrounding code. Use `declare(strict_types=1);` in new PHP files, import classes with `use`,
  indent PHP with four spaces and aim for lines of at most 120 characters.
- Keep PHP 8.1 compatibility. Add a regression test for a bug fix or tests for new behavior.
- Describe user-visible changes under `[Unreleased]` in [CHANGELOG.md](CHANGELOG.md).
  Update the [README](README.md) when installation or usage changes.
- Use [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) for commits and PR titles;
  for example, `fix(cache): isolate file contents by version` or `docs: clarify parser installation`.

## Submitting a pull request

Open the PR against `main`. Keep it focused on one change, explain why it is needed and link the issue it
addresses (`Closes #123` when appropriate). Report the test command and result. For documentation-only changes,
describe how you verified the examples or links instead.
