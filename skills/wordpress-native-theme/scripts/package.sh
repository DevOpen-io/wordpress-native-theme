#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")"
t="${1:?Usage: bash theme/package.sh <folder> [<new-folder> \"<New Name>\"]}"
v=$(sed -n 's/^Version: *//p' "$t/style.css")
if [ $# -ge 3 ]; then
  new="$2"; name="$3"
  tmp=$(mktemp -d)
  trap 'rm -rf "$tmp"' EXIT
  cp -R "$t" "$tmp/$new"
  find "$tmp/$new" -name .DS_Store -delete
  sed -i '' -e "s/^Theme Name: .*/Theme Name: $name/" -e "s/^Text Domain: .*/Text Domain: $new/" "$tmp/$new/style.css"
  grep -q "^Theme Name: $name$" "$tmp/$new/style.css" && grep -q "^Text Domain: $new$" "$tmp/$new/style.css"
  rm -f "$new-$v.zip"
  (cd "$tmp" && zip -rq "$OLDPWD/$new-$v.zip" "$new")
  echo "$(pwd)/$new-$v.zip $(du -h "$new-$v.zip" | cut -f1)"
  exit 0
fi
rm -f "$t-$v.zip"
zip -rq "$t-$v.zip" "$t" -x '*.DS_Store'
echo "$(pwd)/$t-$v.zip $(du -h "$t-$v.zip" | cut -f1)"
