#!/usr/bin/env bash
set -euo pipefail

plugin_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
plugin_slug=${plugin_dir##*/}
output_dir=${1:-"$plugin_dir/../../.."}
mkdir -p -- "$output_dir"
output_dir=$(cd -- "$output_dir" && pwd)

build_dir=$(mktemp -d "$output_dir/.package.XXXXXX")
archive="$build_dir/$plugin_slug.zip"
trap 'if [[ -f $archive ]]; then rm -- "$archive"; fi; rmdir -- "$build_dir"' EXIT

cd -- "$plugin_dir/.."
zip -qr "$archive" \
	"$plugin_slug/$plugin_slug.php" \
	"$plugin_slug/readme.txt" \
	"$plugin_slug/assets" \
	"$plugin_slug/includes"

mv -- "$archive" "$output_dir/"
printf '%s\n' "$output_dir/$plugin_slug.zip"
