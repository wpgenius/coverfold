#!/usr/bin/env bash
# Elementor widget tests in WordPress Playground, on the plugin as it ships.
# Needs Node 22+ and a network connection (npx fetches the Playground CLI and
# Elementor comes from WordPress.org). Exits 1 on any failed check.
#
#   tests/elementor/run.sh
#
# Checks: every widget control renders as expected, the style controls write
# Elementor CSS, Album Station's old widget (as-gallery) still renders, no PHP
# notices from CoverFold, and nothing Elementor-related loads without Elementor.
# Results go to release/elementor/ (ignored by git, not in the zip).
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."
# shellcheck source=../../.github/scripts/lib.sh
. .github/scripts/lib.sh

PLAYGROUND=${PLAYGROUND:-@wp-playground/cli@3.1.61}
out="$PWD/release/elementor"
pkg="$out/package/coverfold"
rm -rf "$out"
mkdir -p "$out"
build_package "$pkg"
cp tests/elementor/*.php "$out/"

run() { # blueprint-file
	npx -y "$PLAYGROUND" run-blueprint --quiet --blueprint="$1" \
		--mount="$pkg:/wordpress/wp-content/plugins/coverfold" --mount="$out:/out"
}

cat > "$out/bp-elementor.json" <<'JSON'
{"preferredVersions":{"php":"8.3","wp":"latest"},
"constants":{"WP_DEBUG":true,"WP_DEBUG_DISPLAY":false,"WP_DEBUG_LOG":"/out/debug.log"},
"steps":[
{"step":"activatePlugin","pluginPath":"coverfold/coverfold.php"},
{"step":"installPlugin","pluginData":{"resource":"wordpress.org/plugins","slug":"elementor"},"options":{"activate":true}},
{"step":"runPHP","code":"<?php require '/out/widget-test.php';"}]}
JSON
cat > "$out/bp-without.json" <<'JSON'
{"preferredVersions":{"php":"7.4","wp":"latest"},
"steps":[
{"step":"activatePlugin","pluginPath":"coverfold/coverfold.php"},
{"step":"runPHP","code":"<?php require '/out/without-elementor.php';"}]}
JSON

echo "Elementor widget..."
run "$out/bp-elementor.json"
cat "$out/results.txt"
echo
echo "Without Elementor..."
run "$out/bp-without.json"
cat "$out/without-elementor.txt"

failed=0
fail() { echo "::error::$1"; failed=1; }
grep -q 'widget=yes legacy=yes legacy_in_panel=no' "$out/results.txt" || fail "The widget or the hidden old widget is not registered."
grep -qE '^controls: ([0-9]+)/\1 pass$' "$out/results.txt" || fail "A widget control failed: $(grep '^FAIL' "$out/results.txt" | head -n 5 | tr '\n' ' ')"
grep -qE '^style css: ([0-9]+)/\1 found' "$out/results.txt" || fail "Style controls missing from Elementor CSS: $(grep '^style css' "$out/results.txt")"
grep -q 'legacy: cards=6 columns3=yes h2_left=yes filters_right=yes zoom=false hideThumbsFs=false widget_class=yes' "$out/results.txt" || fail "Album Station's old widget did not render its settings."
grep -q 'legacy_bare: cards=6 columns4=yes filters=yes' "$out/results.txt" || fail "Album Station's old widget did not use its old defaults."
grep -q '^plugin_notices=0$' "$out/results.txt" || fail "CoverFold raised PHP notices."
if [ -s "$out/debug.log" ] && grep -q '/plugins/coverfold/' "$out/debug.log"; then
	grep '/plugins/coverfold/' "$out/debug.log" | head -n 10
	fail "debug.log has CoverFold messages."
fi
grep -q 'elementor_loaded=no widget_class=no files=class-coverfold-elementor.php$' "$out/without-elementor.txt" || fail "Elementor code loaded without Elementor."
[ "$failed" -eq 0 ] || exit 1
echo "Elementor tests passed."
