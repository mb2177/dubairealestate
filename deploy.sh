#!/usr/bin/env bash
# Раскладывает сайты из репозитория по папкам хостинга. Его запускает pull-deploy.sh (cron, каждые 5 минут).
# Правила безопасности:
#  - пишет только в ~/public_html/<домен> для доменов из sites/, папка которых уже есть на хостинге;
#  - ничего не удаляет, не трогает data/, img/ с чужими файлами и другие сайты;
#  - site.json с ошибкой пропускается, на сайте остаётся прежняя версия;
#  - .htaccess обновляется только у сайтов с htaccess-extra.txt (там строка с версией PHP).
set -u
REPO="$(cd "$(dirname "$0")" && pwd)"
WWW="${WWW:-$HOME/public_html}"
PHP="${PHP:-php}"

note() { if [ "$HEADER" = 0 ]; then echo "[$domain]"; HEADER=1; fi; echo "  $1"; }
put() {  # put <источник> <назначение>: копирует, только если файл отличается
  if ! cmp -s "$1" "$2"; then
    if install -D -m 644 "$1" "$2"; then note "обновлён: ${2#$TARGET/}"; else note "НЕ УДАЛОСЬ записать: ${2#$TARGET/}"; fi
  fi
}

for dir in "$REPO"/sites/*/; do
  domain="$(basename "$dir")"
  case "$domain" in _*|*[!a-zA-Z0-9.-]*) continue ;; esac
  [ -f "$dir/site.json" ] || continue
  HEADER=0
  TARGET="$WWW/$domain"
  if [ ! -d "$TARGET" ]; then note "папки $TARGET нет, сайт пропущен"; continue; fi
  if ! "$PHP" -r 'exit(is_array(json_decode(file_get_contents($argv[1]), true)) ? 0 : 1);' "$dir/site.json"; then
    note "в site.json ошибка (запятая или кавычка), сайт не тронут"; continue
  fi
  # общий шаблон
  while IFS= read -r -d '' f; do
    rel="${f#$REPO/template/}"
    case "$rel" in data/*) continue ;; esac
    if [ "$rel" = ".htaccess" ]; then
      [ -f "$dir/htaccess-extra.txt" ] || continue
      tmp="$(mktemp)"; cat "$f" > "$tmp"; printf '\n' >> "$tmp"; cat "$dir/htaccess-extra.txt" >> "$tmp"
      put "$tmp" "$TARGET/$rel"; rm -f "$tmp"
    else
      put "$f" "$TARGET/$rel"
    fi
  done < <(find "$REPO/template" -type f -print0 | sort -z)
  # файлы самого сайта: site.json, img/
  while IFS= read -r -d '' f; do
    rel="${f#$dir}"
    case "$rel" in htaccess-extra.txt|data/*|.*|*/.*) continue ;; esac
    put "$f" "$TARGET/$rel"
  done < <(find "$dir" -type f -print0 | sort -z)
done
