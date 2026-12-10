#!/usr/bin/env bash
#
# gitlog-for-karl.sh
#
# Produces the gitlog files sent to Karl (tester) for a green build.
#
# Usage:
#   ./gitlog-for-karl.sh <anchor> <build-number>
#
#   <anchor>        last commit Karl has already received
#                  (range: <anchor>..HEAD, anchor itself exclusive)
#   <build-number>  number of the green build, e.g. 1285
#
# Creates in docs/gitlog/:
#   gitlog_j6_Build_<build-number>_original.txt  full log (archive)
#   gitlog_j6_Build_<build-number>.txt           Karl version
#
# Karl version: changes under src/ only, without BwTimeControl,
# without "commit <hash>" and "Author:" lines, and without commits
# that carry no content change (file mode normalization, pure renames).
#
# Exits 0 on success, 1 on usage errors or an invalid anchor.

set -euo pipefail

if [[ $# -ne 2 ]]; then
    echo "Usage: $0 <anchor> <build-number>" >&2
    echo "  <anchor>        last commit Karl has already received" >&2
    echo "  <build-number>  number of the green build, e.g. 1285" >&2
    exit 1
fi

anchor="$1"
build="$2"

topdir=$(git rev-parse --show-toplevel 2>/dev/null) || {
    echo "Error: not inside a git repository." >&2
    exit 1
}
cd "$topdir"

if ! git rev-parse --verify --quiet "${anchor}^{commit}" > /dev/null; then
    echo "Error: anchor '${anchor}' is not a valid commit." >&2
    exit 1
fi

if [[ ! "$build" =~ ^[0-9]+$ ]]; then
    echo "Error: build number '${build}' is not numeric." >&2
    exit 1
fi

logdir="docs/gitlog"
original="${logdir}/gitlog_j6_Build_${build}_original.txt"
karl="${logdir}/gitlog_j6_Build_${build}.txt"
range="${anchor}..HEAD"

mkdir -p "$logdir"

git log "$range" --stat > "$original"

git log "$range" --stat -- src/ \
    ':(exclude,glob,icase)**/*bwtimecontrol*' \
    ':(exclude,glob,icase)**/*bwtimecontrol*/**' \
    | sed '/^commit /d;/^Author: /d' \
    | awk '
        /^Date:/ {
            if (n > 0 && keep) printf "%s", buf
            buf = ""; n = 0; keep = 1
        }
        {
            buf = buf $0 "\n"; n++
        }
        /^ [0-9]+ files? changed, 0 insertions\(\+\), 0 deletions\(-\)$/ { keep = 0 }
        END {
            if (n > 0 && keep) printf "%s", buf
        }
    ' > "$karl"

commits_total=$(git rev-list --count "$range")
commits_karl=$(grep -c '^Date:' "$karl" || true)

echo "Commits since anchor:     ${commits_total}"
echo "Commits in Karl version: ${commits_karl}"
echo "Archive file:             ${original}"
echo "Karl file:                ${karl}"

if [[ "$commits_karl" -eq 0 ]]; then
    echo "Warning: no src changes (without BwTimeControl) since the anchor," >&2
    echo "         the Karl version is empty." >&2
fi

echo "Next anchor (note it for the next run):"
git rev-parse HEAD
