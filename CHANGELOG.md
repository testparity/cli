# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- Matched coverage no longer credits a test whose name merely contains the expected test name (`SuperFooTest` for `FooTest`), or a same-named test in another namespace when the report names the expected test.
- `--show-tests` and the `show_names` rule parameter list the covering tests in table output.
- `parity check --format=json` always writes one JSON document to stdout, including for missing source paths and empty configurations. Notices go to stderr.
- `min_coverage_global` is enforced when no structures are configured.
- Unknown `--format` values and unknown coverage linkers fail with a clear message instead of being ignored.
- A `parity.yaml` that is not a mapping now explains the failure.
- `parity test --output` accepts an absolute path when running the check.
- Cobertura files containing several classes combine their coverage instead of using the last class.
- Coverage links support grouped imports and grouped attributes, and ignore comments.
- The generated `parity.yaml` links to the current repository.

### Security
- Updated Guzzle, PSR-7, phpdotenv, Carbon, Symfony ErrorHandler, and Pint to releases without known advisories.

## [1.5.0] - 2026-11-19

### Added
- JSON check reports include versioned executable and exact associated-test line evidence, source identity hashes, and explicit evidence availability for branch comparisons. Native PHPUnit XML hit-only lists can be completed with explicit full-suite `--suite-coverage` metadata.

## [1.4.1] - 2026-11-15

### Fixed
- Coverage reports no longer infer missing tests for PHP interface declarations with no coverage evidence.

## [1.4.0] - 2026-11-15

### Added
- GitHub coverage reports can compare a full-suite Clover report with the exact associated test and show the gap in percentage points.

## [1.3.0] - 2026-11-15

### Added
- GitHub Markdown coverage reports and a reusable workflow to post or update them on pull requests.
- `parity pr` reports associated, unrelated-only, and uncovered executable lines changed against a Git base ref.
- A reusable TestParity coding-agent skill for diagnosing and closing changed-line coverage gaps.

### Fixed
- Clover reports from Istanbul-based tools (c8, nyc, Jest, Vitest) now count statement lines that contain a branch (`type="cond"`). They were previously skipped, which understated executable lines and could push merged per-test coverage above 100%.
- Merged per-test coverage is capped at 100% when reports from separate runs disagree on executable lines.
- The "Tests that did not match any structure" warning no longer flags every test in projects that use a non-PHP namespace separator, and no longer appends `.php` to their names.
- `parity test` now reports the runner's exit code, says when the runner printed nothing, and suggests installing Xdebug or PCOV when no coverage driver is available.

### Security
- Updated Guzzle to 7.15.5 and Flysystem to 3.36.0 to address CVE-2026-69245, CVE-2026-69246, and CVE-2026-102601.

### Changed
- The PHAR now bundles the MIT `LICENSE`.
- `phpunit.xml.dist` no longer forces coverage reports, so `./vendor/bin/pest` runs without a coverage driver.
- Added `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, and a pull request template.

## [1.2.2] - 2026-07-30

### Fixed
- Checkout-free release publication now passes the repository explicitly to GitHub CLI.

## [1.2.1] - 2026-07-30

### Fixed
- Release automation tests now use deterministic changelog fixtures and remain valid after a release empties the live `Unreleased` section.

## [1.2.0] - 2026-07-30

### Added
- `parity test` execution mode for running each belonging test independently and generating attribution-capable coverage.
- A versioned Parity per-test report directory with strict manifest, report, and path validation.
- Multiple ordered coverage inputs, allowing attribution-rich reports to take precedence over aggregate fallbacks.
- Automated tagged releases with verified PHAR assets, SHA-256 checksums, and a public Packagist installation smoke test.

### Changed
- Per-test report publication is staged and atomic so failed or timed-out runs preserve the last complete report set.
- Release automation now requires curated changelog notes and identical version metadata across source, PHAR, and Packagist installs.

### Security
- Coverage artifacts and report paths are constrained to owned workspace locations before cleanup or publication.
- Test-command placeholders are shell-escaped, and the executable configuration trust boundary is documented explicitly.

## [1.1.1] - 2026-07-06

### Added
- Public badges and documentation for converting language-neutral coverage JSON.

### Changed
- Package version metadata was synchronized to `v1.1.1`.

## [1.1.0] - 2026-07-06

### Added
- Language-neutral coverage attribution through Parity JSON.
- Portable sample configurations spanning PHP, JavaScript, TypeScript, Rust, and common test runners.
- PHAR version reporting through the tracked `VERSION` file.

### Fixed
- PHAR dependency packaging and runtime version fallback.
- CI dependency setup, portable sample coverage fixtures, and coverage-reader formatting.

## [1.0.0] - 2026-04-26

### Added
- S001: CLI Commands & Interface (`check`, `init`, `list-rules`, `plugin` commands)
- S002: Rules System (RuleInterface, RuleResult, CoverageAttributionRule, StructureRule, TestExistsRule, UnreachableRule, FqcnRule)
- S003: Coverage Readers (PHPUnit XML, PEST register.yaml, Clover XML, Cobertura XML)
- S004: Coverage Linkers (SourceFileLinker, XdebugLinker, PhpstormLinker)
- S005: Plugin System (PluginInterface, PluginLoader, official plugins: git, controller, model, service)
- S006: Configuration & Settings (settings.yml, namespace_roots, coverage_attribution, structure_blocks, file_map, min_coverage_global)
- S007: Path & Namespace Mapping (NamespaceHelper, pathToFqcn, sourcePathToTestPath, normalizeRelativePath)
- S008: Output Formats (table/JSON dual format, dynamic columns, directory grouping, exit codes, plugin warning suppression)
- S009: Documentation System (getting-started, installation, configuration, rules, coverage, pest-support, phpunit-support, ci-integration, plugins guides)
- S010: Testing, CI/CD & Binary Distribution (Pest, Pint, Box PHAR, GitHub Actions workflow)
