# Setup Overview

`stud-cli` has one public installer entry point: `setup-stud.sh`. The installer resolves the latest GitHub release and installs one of two modes.

## Recommended Default: PHAR

Use PHAR unless you specifically need a bundled PHP runtime.

```bash
curl -fsSL https://raw.githubusercontent.com/housinganywhere/stud-cli/develop/setup-stud.sh | bash
```

The PHAR path is the stud-cli 5.x line and requires PHP 8.5 (8.5.12 or newer) with `xml`, `curl`, and `mbstring`. PHP 8.4 stays on stud-cli 4.x. It supports `stud update`, so upgrades are managed by the tool.

## Opt-In: Portable

Portable artifacts bundle PHP and are available for:

- Linux amd64, including WSL2
- macOS Apple Silicon (`darwin-arm64`)

```bash
curl -fsSL https://raw.githubusercontent.com/housinganywhere/stud-cli/develop/setup-stud.sh | bash -s -- --portable
```

Portable is useful when installing local PHP is not desirable. It is not yet the default recommendation, but versioned portable installs support `stud update`. Existing legacy portable installs can be repaired by rerunning the latest portable installer, which creates the versioned layout and repoints managed symlinks.

## Installer Options

```bash
--phar       Install the recommended PHAR artifact. This is the default.
--portable   Install the supported portable artifact for this platform.
--force      Reinstall the selected mode even when stud is already present.
--skip-init  Skip the interactive configuration prompt.
```

## Next Steps

- [Linux / WSL setup](linux-wsl.md)
- [macOS setup](macos.md)
- [PHAR details](phar.md)
- [Portable details](portable.md)
- [Migrating 3.x → 4.x](migrating-3x-to-4x.md)
- [Configuration](configuration.md)
