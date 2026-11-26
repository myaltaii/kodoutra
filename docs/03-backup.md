# 3. Бэкапы, восстановление и тестовый сайт

## Как это работает

- `kodoutra-backup.sh` делает один архив `/var/backups/kodoutra/<сайт>-<дата>-<время>.tar`, внутри:
  - дамп базы,
  - архив папки `public`,
  - контрольные суммы,
  - файл `INFO` (какой сайт и когда).
- Таймер systemd запускает копию боевого сайта каждую ночь около 03:30. Копии старше 7 дней удаляются.
- `kodoutra-restore.sh` проверяет контрольные суммы, загружает базу, заменяет файлы и выставляет права.
  Старая папка не удаляется, а сохраняется рядом как `public.before-restore-<время>`.
- Пароль от базы скрипты берут из `configuration.php` сайта. Файл читается как текст и не выполняется.

## Команды

```bash
# Сделать копию сейчас
sudo kodoutra-backup.sh                 # боевой сайт
sudo kodoutra-backup.sh kodoutra-test   # тестовый

# Список копий
sudo ls -lh /var/backups/kodoutra/

# Расписание и журнал
systemctl list-timers kodoutra-backup.timer
journalctl -u kodoutra-backup.service -n 50

# Восстановить боевой сайт (спросит подтверждение)
sudo kodoutra-restore.sh /var/backups/kodoutra/kodoutra-20270301-033012.tar kodoutra
```

## Копия на свой компьютер

Бэкап на том же сервере не спасёт, если пропадёт сам сервер. Поэтому копию нужно периодически скачивать к себе:

```bash
# на сервере: положить свежую копию в домашнюю папку deploy
sudo cp /var/backups/kodoutra/kodoutra-ДАТА.tar ~/ && sudo chown deploy: ~/kodoutra-ДАТА.tar
```

```powershell
# на компьютере
scp deploy@IP_СЕРВЕРА:~/kodoutra-ДАТА.tar .
```

Потом удалить копию из `~/` на сервере.

## Тестовый поддомен

`test.ваш-домен.ru` — отдельная копия сайта. Там сначала проверяются правки заказчика и обновления Joomla, а потом они повторяются на боевом сайте.

Чем тестовый сайт отделён от боевого:

| | Боевой | Тестовый |
|---|---|---|
| Адрес | `ваш-домен.ru` | `test.ваш-домен.ru`, под паролем nginx |
| Папка | `/var/www/kodoutra` | `/var/www/kodoutra-test` |
| Пользователь Linux и пул PHP | `kodoutra` | `kodoutra-test` |
| База и пользователь базы | `kodoutra` | `kodoutra_test` |
| Поисковики | индексируют | `X-Robots-Tag: noindex` |

### Первое создание тестового сайта

Тестовый сайт создаётся копированием боевого. Нужен только свой `configuration.php`:

```bash
sudo install -o kodoutra-test -g kodoutra-test -m 600 \
  /var/www/kodoutra/public/configuration.php /var/www/kodoutra-test/public/configuration.php
sudo nano /var/www/kodoutra-test/public/configuration.php
```

Поменять пять строк:

```php
public $db = 'kodoutra_test';
public $user = 'kodoutra_test';
public $password = 'P_TEST';          // пароль из шага 7 серверной инструкции
public $tmp_path = '/var/www/kodoutra-test/tmp';
public $log_path = '/var/www/kodoutra-test/logs';
```

Можно заодно поменять `$sitename` на `'[ТЕСТ] Код до утра'`, чтобы не перепутать вкладки.

Затем перенести на тестовый сайт свежую копию боевого:

```bash
sudo kodoutra-backup.sh kodoutra
sudo kodoutra-restore.sh /var/backups/kodoutra/kodoutra-ДАТА.tar kodoutra-test
```

Скрипт сохранит `configuration.php` тестового сайта. Поэтому тестовый сайт будет работать со своей базой, а боевой не затронется.

### Обновить тестовый сайт данными боевого

Те же две команды: копия боевого, затем восстановление её в `kodoutra-test`.

## Проверка восстановления (для защиты)

Безопасный сценарий на тестовом сайте:

1. `sudo kodoutra-backup.sh kodoutra-test`: сделать копию.
2. В админке тестового сайта удалить, например, заявку или изменить текст FAQ.
3. Показать, что на сайте изменение видно.
4. `sudo kodoutra-restore.sh /var/backups/kodoutra/kodoutra-test-ДАТА.tar kodoutra-test`.
5. Обновить страницу: всё вернулось.

> ⚠ Восстановление заменяет текущие файлы и таблицы сайта. Всё, что изменили после создания копии, пропадёт. Скрипт показывает, что и куда восстанавливает, и просит ввести имя сайта для подтверждения.
