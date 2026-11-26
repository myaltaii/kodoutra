#!/usr/bin/env bash
#
# Резервная копия сайта Joomla: база данных + файлы в одном архиве.
#
# Использование: sudo kodoutra-backup.sh [сайт]
#   сайт: kodoutra (боевой, по умолчанию) или kodoutra-test
#
# Результат: /var/backups/kodoutra/<сайт>-ГГГГММДД-ЧЧММСС.tar
#   INFO             откуда и когда сделана копия
#   SHA256SUMS       контрольные суммы (проверяются при восстановлении)
#   database.sql.gz  дамп базы
#   files.tar.gz     папка public сайта
#
# Старые копии старше KEEP_DAYS дней удаляются.
# Куда: /usr/local/sbin/kodoutra-backup.sh

set -euo pipefail
umask 077

SITE="${1:-kodoutra}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/kodoutra}"
KEEP_DAYS="${KEEP_DAYS:-7}"
DBCONF="/usr/local/lib/kodoutra/kodoutra-dbconf.php"

die() {
    echo "Ошибка: $*" >&2
    exit 1
}

[[ $EUID -eq 0 ]] || die "запустите через sudo"
[[ "$SITE" =~ ^[a-z0-9-]+$ ]] || die "некорректное имя сайта: $SITE"

SITE_DIR="/var/www/${SITE}"
CONFIG="${SITE_DIR}/public/configuration.php"
[[ -f "$CONFIG" ]] || die "не найден $CONFIG"

DUMP="$(command -v mariadb-dump || command -v mysqldump)" || die "не найден mariadb-dump"

STAMP="$(date +%Y%m%d-%H%M%S)"
ARCHIVE="${BACKUP_DIR}/${SITE}-${STAMP}.tar"

# Временная папка на диске (в /tmp может быть мало места: там оперативная память)
WORK="$(mktemp -d -p /var/tmp kodoutra-backup.XXXXXX)"
trap 'rm -rf "$WORK"' EXIT

# Доступ к базе берём из configuration.php: пароль хранится только там
php "$DBCONF" "$CONFIG" cnf > "${WORK}/my.cnf"
DB_NAME="$(php "$DBCONF" "$CONFIG" db)"

echo "Сайт: ${SITE}, база: ${DB_NAME}"

echo "→ Дамп базы"
"$DUMP" --defaults-extra-file="${WORK}/my.cnf" \
    --single-transaction --quick --routines --triggers \
    --default-character-set=utf8mb4 \
    "$DB_NAME" | gzip -6 > "${WORK}/database.sql.gz"

echo "→ Архив файлов"
tar -C "$SITE_DIR" -czf "${WORK}/files.tar.gz" \
    --exclude='public/cache/*' \
    --exclude='public/administrator/cache/*' \
    public

printf 'site=%s\ncreated=%s\nhost=%s\ndb=%s\n' "$SITE" "$STAMP" "$(hostname)" "$DB_NAME" > "${WORK}/INFO"
( cd "$WORK" && sha256sum database.sql.gz files.tar.gz > SHA256SUMS )

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
tar -C "$WORK" -cf "$ARCHIVE" INFO SHA256SUMS database.sql.gz files.tar.gz

# Удаляем старые копии этого сайта (шаблон «сайт-цифры» не задевает kodoutra-test)
find "$BACKUP_DIR" -maxdepth 1 -type f -name "${SITE}-[0-9]*.tar" -mtime +"$KEEP_DAYS" -print -delete

echo "Готово: ${ARCHIVE} ($(du -h "$ARCHIVE" | cut -f1))"
