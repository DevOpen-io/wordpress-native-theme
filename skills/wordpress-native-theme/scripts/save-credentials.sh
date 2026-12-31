#!/bin/bash
project="${1:?Usage: bash setup/save-credentials.sh <project>}"
read -r -p "WordPress username: " u
read -r -s -p "Application password (hidden while you type): " p; echo
p=${p// /}
if [ -z "$u" ] || [ -z "$p" ]; then echo "Left empty, nothing saved."; exit 1; fi
umask 077
printf '%s:%s' "$u" "$p" > "$HOME/.wp-$project"
chmod 600 "$HOME/.wp-$project"
echo "Saved (~/.wp-$project). You can go back to the chat."
