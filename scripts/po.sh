#!/usr/bin/env bash
# scripts/make-po.sh — regenerate app/languages/en.po from source and merge translations
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"

DIR=app/languages
OUT=$DIR/en.po
NOW=$(date +"%Y-%m-%d %H:%M%z")
FILES=$(mktemp); POT=$(mktemp)
trap 'rm -f "$FILES" "$POT"' EXIT

find . \( -path ./.git -o -path ./app/tests -o -path ./app/vendor -o -path ./app/.cache -o -path ./app/build \) -prune -o \
  -type f \( -name '*.php' -o -name '*.js' \) \
  ! -path ./content/legacy/themes/Peafowl/lib/js/pannellum.js \
  ! -name '*.min.js' \
  ! -name '*-all.js' \
  -print | sed 's|^\./||' | sort > "$FILES"

xgettext \
  --files-from="$FILES" \
  --from-code=UTF-8 \
  --keyword=_s \
  --keyword=_n:1,2 \
  --keyword=_p:1c,2 \
  --keyword=_np:1c,2,3 \
  --output="$POT"

{
cat <<EOF
msgid ""
msgstr ""
"Project-Id-Version: Chevereto V5\n"
"POT-Creation-Date: $NOW\n"
"PO-Revision-Date: $NOW\n"
"Last-Translator: Rodolfo Berríos <inbox@rodolfoberrios.com>\n"
"Language-Team: https://chevereto.com\n"
"Language: en_US\n"
"MIME-Version: 1.0\n"
"Content-Type: text/plain; charset=UTF-8\n"
"Content-Transfer-Encoding: 8bit\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"
"X-Generator: Poedit 3.9\n"
"X-Poedit-Basepath: ../..\n"
"X-Poedit-KeywordsList: ;_s;_n:1,2;_p:1c,2;_np:1c,2,3;PF.fn._s;PF.fn._n:1,2;PF.fn._p:1c,2;PF.fn._np:1c,2,3\n"
"X-Poedit-SourceCharset: UTF-8\n"
"X-Poedit-SearchPath-0: .\n"
"X-Poedit-SearchPathExcluded-0: app/tests\n"
"X-Poedit-SearchPathExcluded-1: app/vendor\n"
"X-Poedit-SearchPathExcluded-2: app/.cache\n"
"X-Poedit-SearchPathExcluded-3: app/build\n"
"X-Poedit-SearchPathExcluded-4: content/legacy/themes/Peafowl/lib/js/pannellum.js\n"
"X-Poedit-SearchPathExcluded-5: *.min.js\n"
"X-Poedit-SearchPathExcluded-6: *-all.js\n"

EOF
awk 'NR==1,/^$/ {next} {print}' "$POT"
} > "$OUT"

msgfmt --check --statistics -o /dev/null "$OUT"

for PO in "$DIR"/*.po; do
  [ "$PO" = "$OUT" ] && continue
  printf '%s: ' "$PO"
  msgmerge --quiet --update --backup=off --previous --no-fuzzy-matching "$PO" "$OUT"
  msgfmt --check-format --check-domain --statistics -o /dev/null "$PO" || true
done
