# Development Guide

This page is for contributors running `stud-cli` from source or changing release and packaging internals.

## Requirements

- PHP 8.5 (8.5.13 or newer). This develop line will ship as stud-cli 5.x. PHP 8.4 stays on stud-cli 4.x. PHP 8.6 will be stud-cli 6.x.
- Composer
- Required PHP extensions: `xml`, `curl`, `mbstring`

## Setup

```bash
composer install
./stud help
./stud config:init
```

## Tests

```bash
vendor/bin/phpunit
vendor/bin/phpunit tests/Architecture/
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix --dry-run --diff
```

`tests/Architecture/` guards presentation boundaries: no direct Logger, console `$io->` output, or ad-hoc translation in handlers/services; frozen allow lists track legacy `WorkflowOutput` usage pending responder migration.

For coverage:

```bash
php -dpcov.enabled=1 -dpcov.directory=. -dpcov.exclude="~vendor~" ./vendor/bin/phpunit --coverage-text
```

## Documentation Maintenance

When command signatures, options, aliases, agent JSON fields, or command output shapes change, refresh the generated command reference:

```bash
stud docs:generate
stud docs:check
```

Use the [documentation playbook update prompt](docs-playbook-update-prompt.md) when a command change also affects the curated workflow playbook, Mermaid schema, feature pages, or README discovery links.

## Build PHAR

```bash
scripts/build-phar --version 1.0.0 --output stud-1.0.0.phar
```

The PHAR holds one dependency tree, the one locked in `composer.lock`. `castor repack` normally adds the Castor release PHAR, which embeds its own Symfony and Composer. Loading both copies in one process mixes their classes, and tracker calls then crash when the Symfony patch versions differ. The script writes a `.castor-vendor/vendor/autoload.php` that points at the project `vendor/`, so Castor runs from the locked `jolicode/castor` package and gets the same patched dependencies. The build fails unless the PHAR contains exactly one copy of the Symfony HTTP client. Check this again when Castor is upgraded. Use `--dry-run` to print the repack args without building.

## Portable Packaging

Portable packaging consumes the canonical PHAR and a platform runtime. See [stud-portable packaging](../stud-portable-prototype.md).

## Foundation upgrade (4.x)

The 4.x line runs on PHP 8.4. Current `develop` is stud-cli **5.x** and runs on PHP 8.5. When PHP 8.6 is released, that line will be stud-cli **6.x**. Spike inventory: [foundation upgrade 4.x](foundation-upgrade-4x.md). Consumer migration: [3.x → 4.x](../setup/migrating-3x-to-4x.md). Packaged binaries always disable Castor AI-agent environment guessing; see [packaging and Castor agent detection](packaging-and-castor-agent-detection.md).

## AI and agent workflows

- [Automation and agent mode](../features/automation.md)
- [Documentation index](../index.md)

## Architecture

- [Engineering conventions](../../CONVENTIONS.md)
- [Responder pattern ADR](../adr-005-responder-pattern-architecture.md)
- [Agent mode ADR](../adr-012-agent-mode-json-io.md)
- [Dual output ADR](../adr-013-responder-based-dual-output.md)
- [Documentation playbook update prompt](docs-playbook-update-prompt.md)
