#!/usr/bin/env bash
# Install the PHP 8.5.12 toolchain used to build stud release artifacts.
# HousingAnywhere Actions cannot use shivammathur/setup-php.
#
# Usage: scripts/install-release-toolchain.sh <linux-amd64|darwin-arm64> <destination-dir>
set -euo pipefail

die() {
    echo "Error: $1" >&2
    exit 1
}

platform="${1:-}"
dest="${2:-}"
[ -n "$platform" ] || die "platform is required"
[ -n "$dest" ] || die "destination directory is required"

case "$platform" in
    linux-amd64)
        php_url="https://dl.static-php.dev/v3/php-bin/gnu-bulk/php-8.5.12-cli-linux-x86_64.tar.gz"
        ;;
    darwin-arm64)
        php_url="https://dl.static-php.dev/v3/php-bin/common/php-8.5.12-cli-macos-aarch64.tar.gz"
        ;;
    *)
        die "Only linux-amd64 and darwin-arm64 are supported"
        ;;
esac

command -v curl >/dev/null 2>&1 || die "curl is required"
command -v tar >/dev/null 2>&1 || die "tar is required"

mkdir -p "$dest"
archive="$dest/php.tar.gz"
curl -fsSL "$php_url" -o "$archive"
tar -xzf "$archive" -C "$dest"
rm -f "$archive"
[ -x "$dest/php" ] || die "static PHP binary was not extracted to $dest/php"

curl -fsSL "https://getcomposer.org/download/2.11.4/composer.phar" -o "$dest/composer.phar"
curl -fsSL "https://github.com/box-project/box/releases/download/4.7.1/box.phar" -o "$dest/box.phar"

cat > "$dest/composer" <<EOF
#!/usr/bin/env bash
exec "$dest/php" "$dest/composer.phar" "\$@"
EOF
cat > "$dest/box" <<EOF
#!/usr/bin/env bash
exec "$dest/php" "$dest/box.phar" "\$@"
EOF
chmod +x "$dest/php" "$dest/composer" "$dest/box"

"$dest/php" "$(dirname -- "${BASH_SOURCE[0]}")/check-php-floor.php"
echo "$dest"
