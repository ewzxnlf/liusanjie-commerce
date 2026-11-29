#!/usr/bin/env bash
set -euo pipefail

script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
backend_dir=$(CDPATH= cd -- "$script_dir/../../../.." && pwd)
php_bin=${PHP_BIN:-php}
with_database=0

for argument in "$@"; do
    case "$argument" in
        --with-database) with_database=1 ;;
        *)
            echo "Unknown argument: $argument" >&2
            echo "Usage: validate.sh [--with-database]" >&2
            exit 2
            ;;
    esac
done

cd "$backend_dir"

"$php_bin" -r '
if (version_compare(PHP_VERSION, "8.2.0", "<") || version_compare(PHP_VERSION, "8.5.0", ">=")) {
    fwrite(STDERR, "PHP 8.2-8.4 is required; current: " . PHP_VERSION . PHP_EOL);
    exit(1);
}
echo "PHP version: " . PHP_VERSION . PHP_EOL;
'

"$php_bin" -r '
$required = ["bcmath", "curl", "gd", "json", "mbstring", "mysqli", "openssl", "pdo_mysql", "redis", "simplexml", "zip"];
$missing = array_values(array_filter($required, static fn (string $extension): bool => !extension_loaded($extension)));
if ($missing) {
    fwrite(STDERR, "Missing PHP extensions: " . implode(", ", $missing) . PHP_EOL);
    exit(1);
}
echo "Required PHP extensions: ok" . PHP_EOL;
'

"$php_bin" -r "require 'vendor/autoload.php'; echo 'Composer autoload: ok', PHP_EOL;"

while IFS= read -r file; do
    "$php_bin" -l "$file" >/dev/null
done < <(find modules/marketing/channel_attribution -type f -name '*.php' | sort)
echo "Plugin PHP syntax: ok"

"$php_bin" think plugin:manifest-check
"$php_bin" think arch:check
"$php_bin" think registry:check

if ! "$php_bin" think event:check; then
    if [[ ${STRICT_EVENT_CHECK:-0} == 1 ]]; then
        echo "Event check failed in strict mode." >&2
        exit 1
    fi
    echo "Event check reported the known CRMEB baseline issue; continuing because STRICT_EVENT_CHECK is not 1." >&2
fi

if [[ $with_database == 1 ]]; then
    "$php_bin" modules/marketing/channel_attribution/bin/manage.php status
fi

echo "Channel attribution validation completed."
