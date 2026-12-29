#!/usr/bin/env bash
# Security check: the WordPress security sniffs in phpcs-security.xml.dist
# (output escaping, input validation and sanitizing, nonces, prepared SQL),
# run so that existing code never blocks a change.
#
#   .github/scripts/security-check.sh                 # lines changed since origin/main
#   .github/scripts/security-check.sh --base <ref>    # lines changed since <ref>
#   .github/scripts/security-check.sh --all           # every finding (composer security)
#
# Default mode: compares the working tree with the merge base of <ref> (default:
# origin's default branch) and reports only findings on lines the change adds
# or edits. An error on such a line fails (exit 1); warnings are shown and never
# fail. Findings on older lines of the changed files are counted, not listed.
# --all: every finding in the repo, with the number of files scanned. For
# reviews; it never fails on findings.
#
# It fails loudly (exit 2) rather than pass when PHPCS is missing or crashes,
# the base ref can't be found, or a changed PHP file that the ruleset doesn't
# exclude is missing from PHPCS's report. No changed PHP files is a pass.
# On GitHub Actions (GITHUB_ACTIONS set) findings are also annotations.
# Locally it sees committed, staged and unstaged edits, not untracked files.
#
# Limit: it checks the lines a change touches. Removing a nonce check, for
# instance, doesn't edit the line that then becomes unsafe, so this does not
# replace a review. Run --all before a release or a WordPress.org submission.
#
# Generic: the same file works in any plugin or theme with vendor/bin/phpcs
# (WordPress Coding Standards) and a phpcs-security.xml.dist (SECURITY_RULESET
# overrides the path). Needs git, php and perl; bash 3.2 is enough.
set -euo pipefail

cd "$(git rev-parse --show-toplevel)"

ruleset=${SECURITY_RULESET:-phpcs-security.xml.dist}
phpcs=${PHPCS:-vendor/bin/phpcs}
mode='diff'
base=

die() { # exit 2: the check could not run, which must never look like a pass
	echo "Security check could not run: $*" >&2
	[ -z "${GITHUB_ACTIONS:-}" ] || echo "::error title=Security check::$*"
	exit 2
}

while [ $# -gt 0 ]; do
	case "$1" in
		--all) mode='all'; shift ;;
		--base) [ $# -ge 2 ] || die "--base needs a ref"; base=$2; shift 2 ;;
		--base=*) base=${1#--base=}; shift ;;
		-h|--help) sed -n '2,30p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
		*) die "unknown argument $1 (use --all or --base <ref>)" ;;
	esac
done

[ -f "$ruleset" ] || die "$ruleset not found"

tmp=$(mktemp -d "${TMPDIR:-/tmp}/security-check.XXXXXX")
trap 'rm -rf "$tmp"' EXIT

run_phpcs() { # files...: JSON report in $tmp/report.json; any crash dies
	local status=0
	[ -x "$phpcs" ] || die "$phpcs not found (run composer install)"
	"$phpcs" -q --standard="$ruleset" --basepath="$PWD" --report=json \
		--report-file="$tmp/report.json" "$@" >"$tmp/phpcs.out" 2>&1 || status=$?
	# PHPCS 3 exits 1 or 2 when it found something; anything else is a failure.
	case "$status" in 0|1|2) ;; *) cat "$tmp/phpcs.out" >&2; die "PHPCS exited with status $status" ;; esac
	php -r '$j = json_decode((string) @file_get_contents($argv[1]), true);
		exit(is_array($j) && isset($j["totals"], $j["files"]) ? 0 : 1);' "$tmp/report.json" \
		|| { cat "$tmp/phpcs.out" >&2; die "PHPCS wrote no readable report"; }
}

# Findings as "type<TAB>file<TAB>line<TAB>column<TAB>source<TAB>message", plus
# "scanned<TAB>file" per file. With a changed-lines file, a sixth "new" column
# says 1 when the line was added or edited.
findings() { # [changed-lines-file]
	php -r '
		$j = json_decode(file_get_contents($argv[1]), true);
		$changed = array();
		if (isset($argv[2])) {
			foreach (file($argv[2], FILE_IGNORE_NEW_LINES) as $l) { $changed[$l] = true; }
		}
		$root = rtrim(getcwd(), "/") . "/";
		foreach ($j["files"] as $file => $data) {
			if (0 === strpos($file, $root)) { $file = substr($file, strlen($root)); }
			echo "scanned\t$file\n";
			foreach ($data["messages"] as $m) {
				$msg = preg_replace("/\s+/", " ", $m["message"]);
				$new = isset($changed[$file . "\t" . $m["line"]]) ? 1 : 0;
				printf("%s\t%s\t%d\t%d\t%s\t%s\t%d\n", $m["type"], $file, $m["line"], $m["column"], $m["source"], $msg, $new);
			}
		}' "$tmp/report.json" "$@"
}

annotate() { # level file line col title message
	[ -n "${GITHUB_ACTIONS:-}" ] || return 0
	local msg=$6 file=$2
	msg=${msg//\%/%25}
	file=${file//\%/%25}
	file=${file//,/%2C}
	printf '::%s file=%s,line=%s,col=%s,title=%s::%s\n' "$1" "$file" "$3" "$4" "$5" "$msg"
}

report() { # level-mode (all|diff): prints findings, sets errors/warnings/older
	errors=0 warnings=0 older=0 crashed=
	while IFS=$'\t' read -r type file line col source message new; do
		[ "$type" != scanned ] || continue
		case "$source" in Internal.*) crashed="$file:$line $message"; continue ;; esac
		if [ "$1" = diff ] && [ "$new" != 1 ]; then older=$((older + 1)); continue; fi
		echo "$type $file:$line:$col  $message ($source)"
		if [ "$type" = ERROR ]; then
			errors=$((errors + 1))
			annotate "$([ "$1" = all ] && echo warning || echo error)" "$file" "$line" "$col" "$source" "$message"
		else
			warnings=$((warnings + 1))
			annotate warning "$file" "$line" "$col" "$source" "$message"
		fi
	done <"$tmp/findings.tsv"
	[ -z "$crashed" ] || die "PHPCS could not process a file: $crashed"
}

# ------------------------------------------------------------------- --all
if [ "$mode" = all ]; then
	run_phpcs
	findings >"$tmp/findings.tsv"
	report all
	scanned=$(grep -c '^scanned	' "$tmp/findings.tsv" || true)
	[ "$scanned" -gt 0 ] || die "PHPCS scanned 0 files"
	echo "Security check (--all): $scanned files scanned, $errors errors, $warnings warnings."
	exit 0
fi

# -------------------------------------------------------- changed lines only
if [ -z "$base" ]; then
	base=$(git symbolic-ref -q --short refs/remotes/origin/HEAD 2>/dev/null || echo origin/main)
fi
git rev-parse -q --verify "$base^{commit}" >/dev/null || die "base '$base' not found (fetch it, or use a full clone)"
merge_base=$(git merge-base "$base" HEAD) || die "no common history between '$base' and HEAD (a shallow clone?)"

# git diff with fixed output whatever the user's settings: plain a/ and b/
# prefixes (diff.noprefix, diff.mnemonicPrefix), no colour, no external diff or
# textconv driver, unquoted paths.
gitdiff() {
	git -c core.quotePath=false -c diff.noprefix=false -c diff.mnemonicPrefix=false \
		diff --no-color --no-ext-diff --no-textconv --src-prefix=a/ --dst-prefix=b/ "$@"
}

# Changed PHP files that still exist (added, modified, renamed, copied), from
# the merge base to the working tree. NUL-separated, so any file name works.
: >"$tmp/files"
gitdiff -z --name-status -M --diff-filter=ACMR "$merge_base" -- >"$tmp/status"
while IFS= read -r -d '' status; do
	IFS= read -r -d '' path
	case "$status" in R*|C*) IFS= read -r -d '' path ;; esac   # the new name
	case "$path" in *.php|*.PHP) printf '%s\0' "$path" >>"$tmp/files" ;; esac
done <"$tmp/status"

# Drop files the ruleset excludes: PHPCS checks a file named on the command line
# even when an exclude-pattern matches it, so the patterns are applied here.
perl -0ne '
	s/<rule\b.*?<\/rule>//gs;   # only the top-level patterns
	while (/<exclude-pattern(\s+type="relative")?\s*>(.*?)<\/exclude-pattern>/gs) {
		print(($1 ? "rel" : "abs"), "\t$2\n");
	}' "$ruleset" >"$tmp/excludes"
: >"$tmp/check"
excluded=0
while IFS= read -r -d '' f; do
	if ROOT="$PWD" FILE="$f" perl -e '
		open my $h, "<", $ARGV[0] or exit 1;
		while (<$h>) {
			chomp; my ($kind, $p) = split /\t/, $_, 2;
			$p =~ s/\\,/,/g; $p =~ s/\*/.*/g;
			my $path = $kind eq "rel" ? $ENV{FILE} : "$ENV{ROOT}/$ENV{FILE}";
			exit 0 if $path =~ /$p/i;
		}
		exit 1;' "$tmp/excludes"; then
		excluded=$((excluded + 1))
	else
		printf '%s\0' "$f" >>"$tmp/check"
	fi
done <"$tmp/files"

if [ ! -s "$tmp/check" ]; then
	echo "Security check: no changed PHP files to check since $base ($excluded excluded by $ruleset)."
	exit 0
fi

# Added or edited lines: "file<TAB>line", from the -U0 hunks of the new side.
# Each hunk is read for exactly the line counts in its @@ header, so an added
# line that looks like a header ("++ $i;" becomes "+++ $i;") stays a line.
gitdiff -U0 -M "$merge_base" -- >"$tmp/diff"
perl -ne '
	if ($old > 0 || $new > 0) {   # inside a hunk
		if (/^\+/) { print "$f\t$ln\n" if defined $f; $ln++; $new--; }
		elsif (/^-/) { $old--; }
		elsif (/^ /) { $ln++; $old--; $new--; }
		next;
	}
	if (/^diff --git /) { $f = undef; next }
	if (/^\+\+\+ (.*?)\t?$/) { $f = $1; $f = ($f eq "/dev/null") ? undef : ($f =~ s#^b/##r); next }
	if (/^@@ -\d+(?:,(\d+))? \+(\d+)(?:,(\d+))? @@/) {
		($old, $ln, $new) = (defined $1 ? $1 : 1, $2, defined $3 ? $3 : 1);
	}' "$tmp/diff" >"$tmp/changed"

# Files with added lines, from --numstat (added > 0): each must have changed
# lines recorded above, or the parsing went wrong. A pure rename or an edit
# that only deletes lines has none, legitimately.
gitdiff -z --numstat -M "$merge_base" -- | perl -0ne '
	chomp;
	if (/^(\d+|-)\t(\d+|-)\t(.*)$/s) {
		($add, $path) = ($1, $3);
		if ($path eq "") { $want = 2; next }   # a rename: old and new names follow
		print "$path\n" if $add ne "-" && $add > 0;
		next;
	}
	if ($want) { $want--; print "$_\n" if $want == 0 && $add ne "-" && $add > 0; }
'  >"$tmp/added"

files=()
while IFS= read -r -d '' f; do files+=("$f"); done <"$tmp/check"
run_phpcs "${files[@]}"
findings "$tmp/changed" >"$tmp/findings.tsv"

# Every file handed to PHPCS must be in its report: "0 files checked" is no pass.
missing=0
for f in "${files[@]}"; do
	if ! grep -qxF "scanned	$f" "$tmp/findings.tsv"; then
		echo "Not scanned: $f" >&2
		missing=$((missing + 1))
	fi
done
[ "$missing" -eq 0 ] || die "$missing changed PHP file(s) missing from PHPCS's report"

# A file with added lines but no changed line recorded means the diff was misread.
# (No pipe into grep -q here: under pipefail its early exit fails the pipeline.)
cut -f1 "$tmp/changed" | sort -u >"$tmp/changed-files"
for f in "${files[@]}"; do
	if grep -qxF "$f" "$tmp/added" && ! grep -qxF "$f" "$tmp/changed-files"; then
		die "$f has added lines, but none were read from the diff"
	fi
done

report diff
summary="Security check since $base: ${#files[@]} changed PHP file(s) scanned"
[ "$excluded" -eq 0 ] || summary="$summary, $excluded excluded by $ruleset"
echo "$summary. On changed lines: $errors errors, $warnings warnings."
if [ "$older" -gt 0 ]; then
	echo "$older finding(s) on older lines of these files are not counted (composer security lists them)."
fi
if [ "$errors" -gt 0 ]; then
	echo "Fix the errors above: escape output late, validate and sanitize input, verify nonces and capabilities, prepare SQL." >&2
	exit 1
fi
