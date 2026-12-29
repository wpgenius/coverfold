#!/usr/bin/env bash
# Plugin name check for WordPress.org: the plugin's own name, or a candidate.
# Report only: it never fails a build, and run.sh leaves it out of CI.
#
#   bin/presubmit/name-check.sh                   # the plugin's own name
#   bin/presubmit/name-check.sh "Candidate Name"  # a name you are considering
#   bin/presubmit/run.sh name                     # same as the first
#
# Needs curl and jq; the only network calls go to api.wordpress.org.
# The banned, discouraged and trademark lists, and the placeholder names, are
# read from .claude/skills/wp-plugin-directory-guidelines/references/naming-rules.md
# (NAMING_RULES overrides the path), so they have one source.
#
# It writes release/presubmit/name-check.txt (name-check-<slug>.txt for a
# candidate) and prints it. Lines:
#
#   name=                 the name checked (entities decoded)
#   candidate=yes|no
#   header_name=          own name only: "Plugin Name:" in the main plugin file
#   readme_name=          own name only: "=== Name ===" in readme.txt
#   names_match=yes|no    own name only: the two are identical
#   alnum_chars=N         latin letters and digits in the name
#   technical_length=ok|fail       at least 5 of them
#   technical_placeholder=ok|fail  not a placeholder name ("Plugin Name", ...)
#   slug=                 own name: PLUGIN_SLUG, else Text Domain, else the
#                         file name; candidate: derived from the name
#   slug_source=PLUGIN_SLUG|Text Domain|file name|name
#   name_slug=            the slug derived from the name (lowercase a-z0-9 and
#                         hyphens, at most 50 characters; WordPress.org makes
#                         the final one)
#   slug_format=ok|fail   lowercase a-z0-9 and single hyphens, at most 50
#   BLOCKED name: ...     a banned term in the name
#   WARN name: ...        a discouraged term in the name, or a -press word
#   BLOCKED slug: ...     a trademark from Plugin Check's static slug list
#   terms=ok|unavailable  unavailable when naming-rules.md is missing
#   slug_status=free|taken|listed|unknown
#                         listed: taken by a plugin with exactly this name
#                         (this plugin, if it is already in the directory)
#   slug_owner=           name | slug | active_installs of the plugin on it
#   search_full=          the search for the whole name
#   search_core=          the search for the name without stop words
#   search_tail=          the search for the descriptive part: the text after
#                         the first " - ", en or em dash, or colon; else the
#                         name without its first word (2+ words left). An
#                         invented leading word hides similar names from the
#                         other searches.
#   result=               name | slug | active_installs, each plugin once
#   SIMILAR ...           a result with the same words in any order as the
#                         name, or as the descriptive part (case-insensitive,
#                         stop words ignored)
#   results=N similar=N
#   no_results=           why every search coming back empty means review:
#                         the queries may be too specific
#   name_check=blocked|review|clear
#     blocked: a BLOCKED line, names_match=no, a technical fail, or slug taken
#     review:  WARN or SIMILAR lines, any search result, no result at all,
#              a search error, slug listed or unknown, or terms unavailable
#     clear:   none of these (so only when the searches can't run either
#              way; in practice the searches always ask for a look)
#
# Whether a name is generic, describes the plugin, or is too close to a result
# is a judgment the report leaves to you (or Claude).
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."
# shellcheck source=../../.github/scripts/lib.sh
. .github/scripts/lib.sh

for tool in curl jq perl; do
	command -v "$tool" >/dev/null || { echo "name-check needs $tool" >&2; exit 2; }
done

rules=${NAMING_RULES:-.claude/skills/wp-plugin-directory-guidelines/references/naming-rules.md}
api=https://api.wordpress.org/plugins/info/1.2/
stop_words=' a an and by for from in into of on or the to with using your my plugin plugins wp wordpress '

decode() { # HTML entities to text, as Plugin Check compares names
	perl -CSD -pe 's/&#(\d+);/chr($1)/ge; s/&#x([0-9a-f]+);/chr(hex($1))/gie;
		s/&quot;/"/g; s/&apos;/\x27/g; s/&lt;/</g; s/&gt;/>/g; s/&nbsp;/ /g; s/&amp;/&/g'
}
lower() { tr '[:upper:]' '[:lower:]'; }
tokens() { # lowercase words (letters and digits, any script), space separated
	perl -CSD -ne 'print join(" ", grep { length } split /[^\p{L}\p{N}]+/, lc), "\n"' | trim
}
trim() { sed -E 's/^[[:space:]]+//; s/[[:space:]]+$//'; }
slugify() { # close to sanitize_title(): accents dropped, a-z0-9 and hyphens
	perl -CSD -MUnicode::Normalize -pe '$_ = NFD($_); s/\p{Mn}//g; $_ = lc;
		s/&/ /g; s/[^a-z0-9]+/-/g; s/^-+|-+$//g; $_ = substr($_, 0, 50); s/-+$//'
}
core_words() { # lowercase words without stop words, in order, one line
	tokens | tr ' ' '\n' | grep -v '^$' \
		| while read -r w; do case "$stop_words" in *" $w "*) ;; *) echo "$w" ;; esac; done \
		| tr '\n' ' ' | trim
}
words() { # the same, sorted and once each: equal for the same words in any order
	core_words | tr ' ' '\n' | sort -u | tr '\n' ' ' | trim
}
ere() { sed 's/[][\.*^$+?(){}|/]/\\&/g'; } # escape for grep -E

candidate=no
if [ $# -gt 0 ] && [ -n "$1" ]; then
	candidate=yes
	name=$(printf '%s' "$1" | decode | trim)
fi

out="$PWD/release/presubmit"
mkdir -p "$out"

if [ "$candidate" = no ]; then
	main_file=$(main_plugin_file)
	header_name=$(head -n 30 "$main_file" | sed -nE 's/^[[:space:]/*#@]*Plugin Name:[[:space:]]*(.*)$/\1/Ip' | head -n 1 | decode | trim)
	readme_name=$(sed -nE 's/^===[[:space:]]*(.*[^[:space:]])[[:space:]]*===[[:space:]]*$/\1/p' readme.txt 2>/dev/null | head -n 1 | decode | trim)
	name=$header_name
	text_domain=$(head -n 30 "$main_file" | sed -nE "s/^[[:space:]/*#@]*Text Domain:[[:space:]]*([^[:space:]]+).*/\1/Ip" | head -n 1)
	if [ -n "${PLUGIN_SLUG:-}" ]; then
		slug=$PLUGIN_SLUG slug_source=PLUGIN_SLUG
	elif [ -n "$text_domain" ]; then
		slug=$text_domain slug_source='Text Domain'
	else
		slug=$(basename "$main_file" .php) slug_source='file name'
	fi
fi
name_slug=$(printf '%s' "$name" | slugify)
if [ "$candidate" = yes ]; then
	slug=$name_slug slug_source=name
	report="$out/name-check-${slug:-empty}.txt"
else
	report="$out/name-check.txt"
fi
: >"$report"
say() { printf '%s\n' "$*" >>"$report"; }

blocked=0 review=0

say "name=$name"
say "candidate=$candidate"
if [ "$candidate" = no ]; then
	say "header_name=$header_name"
	say "readme_name=$readme_name"
	if [ -n "$header_name" ] && [ "$header_name" = "$readme_name" ]; then
		say "names_match=yes"
	else
		say "names_match=no"
		blocked=1
	fi
fi

# Technical rules.
alnum=$(printf '%s' "$name" | LC_ALL=C tr -cd 'A-Za-z0-9' | wc -c | tr -d ' ')
say "alnum_chars=$alnum"
if [ "$alnum" -ge 5 ]; then say "technical_length=ok"; else say "technical_length=fail"; blocked=1; fi
placeholders=
if [ -f "$rules" ]; then
	placeholders=$(grep -i 'placeholder names' "$rules" | grep -oE '`"[^"]+"`' | tr -d '`"' || true)
fi
name_l=$(printf '%s' "$name" | lower)
placeholder=ok
while IFS= read -r p; do
	[ -n "$p" ] && [ "$name_l" = "$(printf '%s' "$p" | lower)" ] && placeholder=fail
done <<<"$placeholders"
say "technical_placeholder=$placeholder"
[ "$placeholder" = ok ] || blocked=1
say "slug=$slug"
say "slug_source=$slug_source"
say "name_slug=$name_slug"
if [ ${#slug} -le 50 ] && printf '%s' "$slug" | grep -qE '^[a-z0-9]+(-[a-z0-9]+)*$'; then
	say "slug_format=ok"
else
	say "slug_format=fail"
	blocked=1
fi

# Terms, from naming-rules.md.
table() { # heading level: print "level<TAB>edge<TAB>term<TAB>reason" per term
	awk -v h="$1" '$0 == h { s = 1; next } s && /^#/ { exit } s && /^\|/ { print }' "$rules" \
		| tail -n +3 | while IFS='|' read -r _ terms reason _; do
			edge=no
			case "$terms" in *"beginning or end"*) edge=yes ;; esac
			reason=$(printf '%s' "$reason" | trim)
			printf '%s' "$terms" | sed -E 's/ *\(.*$//' | tr ',' '\n' | trim | grep -v '^$' \
				| while IFS= read -r t; do printf '%s\t%s\t%s\t%s\n' "$2" "$edge" "$t" "$reason"; done
		done
}
if [ -f "$rules" ]; then
	say "terms=ok"
	reported=' '
	while IFS=$'\t' read -r level edge term reason; do
		t=$(printf '%s' "$term" | lower)
		case "$reported" in *" $t "*) continue ;; esac
		e=$(printf '%s' "$t" | ere)
		if [ "$edge" = yes ]; then
			pattern="^$e([^a-z0-9]|\$)|(^|[^a-z0-9])$e\$"
		else
			pattern="(^|[^a-z0-9])$e([^a-z0-9]|\$)"
		fi
		if printf '%s' "$name_l" | grep -qE "$pattern"; then
			say "$level name: \"$term\" ($reason)"
			reported="$reported$t "
			if [ "$level" = BLOCKED ]; then blocked=1; else review=1; fi
		fi
	done < <(table '#### Banned Terms (hard block)' BLOCKED; table '#### Discouraged Terms (must be removed)' WARN)
	for w in $(printf '%s' "$name_l" | tr -c 'a-z0-9\n' ' '); do
		case "$w" in *press) [ "$w" != press ] && [ "$w" != wordpress ] \
			&& { say "WARN name: \"$w\" (a -press portmanteau with the WordPress trademark)"; review=1; } ;; esac
	done
	trademarks=$(awk '/^### Trademark Slug List/ { s = 1 } s && /^```/ { if (f) exit; f = 1; next } f' "$rules" \
		| tr ',' '\n' | tr -d ' \t' | grep -v '^$' || true)
	hit=no
	for t in $trademarks; do
		case "$t" in
			*-) [ "${slug#"$t"}" != "$slug" ] && { say "BLOCKED slug: \"$t\" (may not start the slug)"; hit=yes; } ;;
			woocommerce)
				rest=$(printf '%s' "$slug" | sed -E 's/(for|with|using|and)-woocommerce//g')
				case "$rest" in *woocommerce*) say "BLOCKED slug: \"woocommerce\" (only as for-, with-, using- or and-woocommerce)"; hit=yes ;; esac ;;
			*) case "$slug" in *"$t"*) say "BLOCKED slug: \"$t\" (may not appear anywhere in the slug)"; hit=yes ;; esac ;;
		esac
	done
	case "$slug" in woo*) say "BLOCKED slug: \"woo\" (no slug may start with woo)"; hit=yes ;; esac
	[ "$hit" = no ] || blocked=1
else
	say "terms=unavailable ($rules is missing)"
	review=1
fi

# The slug on WordPress.org.
fetch() { # url: body, or nothing when the request failed
	curl -sS --max-time 20 -w '\n%{http_code}' "$1" 2>/dev/null || true
}
info=$(fetch "$api?action=plugin_information&request%5Bslug%5D=$slug&request%5Bfields%5D%5Bsections%5D=0")
code=$(printf '%s' "$info" | tail -n 1)
body=$(printf '%s' "$info" | sed '$d')
owner=
if [ "$code" = 404 ] && [ "$(printf '%s' "$body" | jq -r '.error? // empty' 2>/dev/null)" = 'Plugin not found.' ]; then
	slug_status=free
elif [ "$code" = 200 ] || { [ "$code" = 404 ] && printf '%s' "$body" | jq -e '.error?' >/dev/null 2>&1; }; then
	owner_name=$(printf '%s' "$body" | jq -r '.name // .error // ""' | decode)
	owner="$owner_name | $slug | $(printf '%s' "$body" | jq -r '.active_installs // "closed"')"
	if [ "$candidate" = no ] && [ "$owner_name" = "$name" ]; then slug_status=listed; else slug_status=taken; fi
else
	slug_status=unknown
fi
say "slug_status=$slug_status"
[ -z "$owner" ] || say "slug_owner=$owner"
case "$slug_status" in taken) blocked=1 ;; listed|unknown) review=1 ;; esac

# Similar names in the directory.
own_words=$(printf '%s' "$name" | words)
core=$(printf '%s' "$name" | core_words)
# The descriptive part: after the first " - ", en/em dash or colon, else the
# name without its first word when at least two words are left.
tail_part=$(printf '%s' "$name" | perl -CSD -ne 'chomp;
	if (/^.*?(?:\s-\s|[\x{2013}\x{2014}:])\s*(.+)$/) { print $1 }
	else { my @w = split " "; print join(" ", @w[1 .. $#w]) if @w >= 3 }' | trim)
tail_words=
[ -z "$tail_part" ] || tail_words=$(printf '%s' "$tail_part" | words)
results= seen=' ' count=0 similar=0
search() { # query
	local q r c b
	q=$(printf '%s' "$1" | jq -sRr @uri)
	r=$(fetch "$api?action=query_plugins&request%5Bsearch%5D=$q&request%5Bper_page%5D=10")
	c=$(printf '%s' "$r" | tail -n 1)
	b=$(printf '%s' "$r" | sed '$d')
	if [ "$c" != 200 ]; then
		say "search_error=$1 (HTTP $c)"
		review=1
		return
	fi
	results="$results$(printf '%s' "$b" | jq -r '.plugins[]? | "\(.slug)\t\(.name)\t\(.active_installs)"')"$'\n'
}
say "search_full=$name"
search "$name"
if [ -n "$core" ] && [ "$core" != "$(printf '%s' "$name" | tokens)" ]; then
	say "search_core=$core"
	search "$core"
fi
if [ -n "$tail_part" ] && [ "$tail_part" != "$name" ] \
	&& [ "$(printf '%s' "$tail_part" | tokens)" != "$core" ]; then
	say "search_tail=$tail_part"
	search "$tail_part"
fi
while IFS=$'\t' read -r r_slug r_name r_installs; do
	[ -n "$r_slug" ] || continue
	case "$seen" in *" $r_slug "*) continue ;; esac
	seen="$seen$r_slug "
	[ "$slug_status" = listed ] && [ "$r_slug" = "$slug" ] && continue
	r_name=$(printf '%s' "$r_name" | decode)
	count=$((count + 1))
	say "result=$r_name | $r_slug | $r_installs"
	r_words=$(printf '%s' "$r_name" | words)
	if { [ -n "$own_words" ] && [ "$r_words" = "$own_words" ]; } \
		|| { [ -n "$tail_words" ] && [ "$r_words" = "$tail_words" ]; }; then
		say "SIMILAR $r_name | $r_slug | $r_installs"
		similar=$((similar + 1))
	fi
done <<<"$results"
say "results=$count similar=$similar"
if [ "$count" -eq 0 ]; then
	say "no_results=every search came back empty, which can mean the queries were too specific: search the descriptive words yourself"
fi
review=1

if [ "$blocked" -ne 0 ]; then
	say "name_check=blocked"
elif [ "$review" -ne 0 ]; then
	say "name_check=review"
else
	say "name_check=clear"
fi
cat "$report"
echo "Report: $report"
