#!/usr/bin/env bash
# Лежит на сервере ВНЕ репозитория: ~/repos/pull-deploy.sh. Cron запускает его каждые 5 минут.
# Забирает свежую версию с GitHub и запускает deploy.sh. В ~/repos/deploy.log пишет только если что-то изменилось или сломалось.
LOG="$HOME/repos/deploy.log"
cd "$HOME/repos/dubairealestate" || exit 1
exec 9>"$HOME/repos/.lock"; flock -n 9 || exit 0
if ! git fetch -q origin main 2>>"$LOG"; then echo "$(date -u '+%F %T') git fetch не удался" >> "$LOG"; exit 1; fi
git reset -q --hard origin/main
out="$(bash deploy.sh 2>&1)"
[ -n "$out" ] && printf '%s %s\n%s\n' "$(date -u '+%F %T')" "$(git rev-parse --short HEAD)" "$out" >> "$LOG"
exit 0
