#!/usr/bin/env bash
#
# Восстановление сайта из архива kodoutra-backup.sh.
#
# Использование: sudo kodoutra-restore.sh <архив.tar> [сайт] [--yes]
#   сайт: куда восстанавливать, kodoutra (по умолчанию) или kodoutra-test
#   --yes: не спрашивать подтверждение
#
# Что делает:
#   1. Проверяет контрольные суммы архива.
#   2. Загружает дамп в базу ЦЕЛЕВОГО сайта (таблицы из архива заменяют текущие).
#   3. Заменяет папку public; старая сохраняется рядом как public.before-restore-<время>.
#   4. Оставляет configuration.php целевого сайта: у боевого и тестового сайта разные
#      базы и пароли. Если его нет (сервер собран заново), берёт его из архива.
#
# Так можно и восстановить боевой сайт, и перенести копию боевого на тестовый.
# Куда: /usr/local/sbin/kodoutra-restore.sh

set -euo pipefail
umask 077

ARCHIVE="${1:-}"
TARGET="${2:-kodoutra}"
CONFIRM="${3:-}"
DBCONF="/usr/local/lib/kodoutra/kodoutra-dbconf.php"

die() {
    echo "Ошибка: $*" >&2
    exit 1
}

[[ $EUID -eq 0 ]] || die "запустите через sudo"
[[ -n "$ARCHIVE" && -f "$ARCHIVE" ]] || die "укажите файл архива: kodoutra-restore.sh <архив.tar> [сайт]"
[[ "$TARGET" =~ ^[a-z0-9-]+$ ]] || die "некорректное имя сайта: $TARGET"
id "$TARGET" >/dev/null 2>&1 || die "нет системного пользователя $TARGET"

CLIENT="$(command -v mariadb || command -v mysql)" || die "не найден клиент mariadb"

TARGET_DIR="/var/www/${TARGET}"
PUBLIC="${TARGET_DIR}/public"
STAMP="$(date +%Y%m%d-%H%M%S)"

WORK="$(mktemp -d -p /var/tmp kodoutra-restore.XXXXXX)"
trap 'rm -rf "$WORK"' EXIT

echo "→ Проверка архива"
tar -C "$WORK" -xf "$ARCHIVE" INFO SHA256SUMS database.sql.gz files.tar.gz
( cd "$WORK" && sha256sum --quiet -c SHA256SUMS ) || die "контрольные суммы не совпали, архив повреждён"

SOURCE="$(sed -n 's/^site=//p' "${WORK}/INFO")"
CREATED="$(sed -n 's/^created=//p' "${WORK}/INFO")"

mkdir -p "${WORK}/files"
tar -C "${WORK}/files" -xzf "${WORK}/files.tar.gz"
[[ -f "${WORK}/files/public/configuration.php" ]] || die "в архиве нет public/configuration.php"

# Какой configuration.php будет у сайта после восстановления
if [[ -f "${PUBLIC}/configuration.php" ]]; then
    cp -p "${PUBLIC}/configuration.php" "${WORK}/configuration.php"
    CONFIG_NOTE="остаётся текущий configuration.php сайта ${TARGET}"
elif [[ "$SOURCE" == "$TARGET" ]]; then
    cp -p "${WORK}/files/public/configuration.php" "${WORK}/configuration.php"
    CONFIG_NOTE="configuration.php берётся из архива"
else
    die "у сайта ${TARGET} нет configuration.php. Сначала создайте его (см. docs/03-backup.md), иначе сайт подключится к базе ${SOURCE}"
fi

# Таблицы из архива должны подойти к целевому сайту
ARCHIVE_PREFIX="$(php "$DBCONF" "${WORK}/files/public/configuration.php" prefix)"
TARGET_PREFIX="$(php "$DBCONF" "${WORK}/configuration.php" prefix)"
[[ "$ARCHIVE_PREFIX" == "$TARGET_PREFIX" ]] || die "разные префиксы таблиц: в архиве ${ARCHIVE_PREFIX}, у сайта ${TARGET_PREFIX}"

php "$DBCONF" "${WORK}/configuration.php" cnf > "${WORK}/my.cnf"
DB_NAME="$(php "$DBCONF" "${WORK}/configuration.php" db)"

echo
echo "  Архив:          ${ARCHIVE}"
echo "  Копия сайта:    ${SOURCE}, сделана ${CREATED}"
echo "  Восстановить в: ${TARGET} (папка ${PUBLIC}, база ${DB_NAME})"
echo "  Настройки:      ${CONFIG_NOTE}"
echo

if [[ "$CONFIRM" != "--yes" ]]; then
    echo "ВНИМАНИЕ: текущие файлы и таблицы сайта ${TARGET} будут заменены."
    read -r -p "Для подтверждения введите имя сайта (${TARGET}): " ANSWER
    [[ "$ANSWER" == "$TARGET" ]] || die "отменено"
fi

echo "→ Загрузка базы"
gunzip -c "${WORK}/database.sql.gz" | "$CLIENT" --defaults-extra-file="${WORK}/my.cnf" "$DB_NAME"

echo "→ Замена файлов"
if [[ -d "$PUBLIC" ]]; then
    mv "$PUBLIC" "${TARGET_DIR}/public.before-restore-${STAMP}"
fi
mkdir -p "$TARGET_DIR"
mv "${WORK}/files/public" "$PUBLIC"
cp -p "${WORK}/configuration.php" "${PUBLIC}/configuration.php"
rm -rf "${PUBLIC}/cache/"* "${PUBLIC}/administrator/cache/"*

echo "→ Права доступа"
chown -R "${TARGET}:www-data" "$PUBLIC"
find "$PUBLIC" -type d -exec chmod 750 {} +
find "$PUBLIC" -type f -exec chmod 640 {} +
chown "${TARGET}:${TARGET}" "${PUBLIC}/configuration.php"
chmod 600 "${PUBLIC}/configuration.php"

echo
echo "Готово. Сайт ${TARGET} восстановлен из копии ${SOURCE} от ${CREATED}."
if [[ -d "${TARGET_DIR}/public.before-restore-${STAMP}" ]]; then
    echo "Прежние файлы: ${TARGET_DIR}/public.before-restore-${STAMP} (удалите вручную, когда всё проверите)."
fi
