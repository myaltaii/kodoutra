# 1. Сервер с нуля

**Debian 13** на VPS (Timeweb Cloud). Хватит 1 ядра, 2 ГБ памяти и 15 ГБ диска.

> ⚠ Именно Debian 13, не 12. Joomla 6 требует PHP 8.3 или новее. В Debian 13 из коробки PHP 8.4, а в Debian 12 только PHP 8.2, и Joomla 6 на нём не запустится.

Команды выполняются по порядку. `$DOMAIN` — адрес сайта (см. шаг 0).

> ⚠ Шаги 4–5 меняют вход на сервер. Делайте их внимательно и всегда держите открытым второе окно с работающим входом.

## 0. Что нужно заранее

- **SSH-ключ на своём компьютере.** В PowerShell на Windows:

  ```powershell
  ssh-keygen -t ed25519
  ```

  Открытый ключ лежит в `C:\Users\<имя>\.ssh\id_ed25519.pub`. Его вставляют в панели Timeweb при создании сервера.
  Закрытый ключ (`id_ed25519` без `.pub`) никому не отправляйте и никуда не загружайте.

- **Адрес сайта.** Сервер арендуется на несколько дней, а домен регистрируется минимум на год,
  поэтому используется бесплатный сервис [sslip.io](https://sslip.io). Любое имя, в котором есть IP,
  он сам направляет на этот IP. Ничего покупать и настраивать в DNS не нужно. Для сервера с IP `1.2.3.4`:

  | Сайт | Адрес |
  |---|---|
  | Боевой | `kodoutra.1.2.3.4.sslip.io` |
  | Тестовый | `test.kodoutra.1.2.3.4.sslip.io` |
  | www (перенаправляется на боевой) | `www.kodoutra.1.2.3.4.sslip.io` |

  Проверка с компьютера: `nslookup test.kodoutra.1.2.3.4.sslip.io` должен показать `1.2.3.4`.

  С собственным доменом всё так же, только в его DNS нужны три записи A на IP сервера: `@`, `www`, `test`.

## 1. Первый вход и обновления

```bash
ssh root@IP_СЕРВЕРА
apt update && apt full-upgrade -y
timedatectl set-timezone Europe/Moscow
```

## 2. Пользователь для работы

Под root каждый день не работаем. Создаём `deploy` с правом `sudo` и переносим ему ключ:

```bash
adduser deploy                     # пароль понадобится для sudo, по SSH он не используется
usermod -aG sudo deploy
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
install -m 600 -o deploy -g deploy /root/.ssh/authorized_keys /home/deploy/.ssh/authorized_keys
```

**Во втором окне** проверяем: `ssh deploy@IP_СЕРВЕРА`, затем `sudo -v`. Дальше всё делаем под `deploy`.

## 3. Код проекта на сервере

Файлы проекта нужно положить в `/home/deploy/kodoutra`. Способов два.

**Через FileZilla (SFTP)**

1. Файл → Менеджер сайтов → Новый сайт:
   - протокол **SFTP**, не FTP: FTP на сервере нет, и он передаёт данные без шифрования;
   - хост: IP сервера, порт 22;
   - тип входа: **Файл ключа**, пользователь `deploy`;
   - файл ключа: `C:\Users\<имя>\.ssh\id_ed25519`. FileZilla предложит сконвертировать его в `.ppk`, соглашайтесь.
2. Передача → Тип передачи → **Двоичный**. В текстовом режиме переводы строк могут испортиться, и bash-скрипты перестанут запускаться.
3. Справа (сервер) создать папку `/home/deploy/kodoutra`. Слева выделить содержимое папки проекта (`content`, `docs`, `extensions`, `server`, `tools` и файлы в корне) и перетащить вправо.
   Папки `.git` и `dist` загружать не нужно.
4. Туда же, в `/home/deploy/`, загрузить скачанный `Joomla_…-Full_Package.zip`: он пригодится на шаге 11.

> ⚠ Файлы грузятся в домашнюю папку `deploy`, а не сразу в `/var/www`: туда у `deploy` нет прав, и это правильно. По местам их раскладывают команды ниже через `sudo`.

**Через git** (если проект выложен на GitHub)

```bash
sudo apt install -y git
git clone https://github.com/myaltaii/kodoutra.git ~/kodoutra
```

Дальше одинаково:

```bash
sudo apt install -y curl
cd ~/kodoutra
IP=$(curl -4 -s https://ifconfig.me)   # внешний IP сервера (сверьте с панелью Timeweb)
DOMAIN=kodoutra.$IP.sslip.io
echo "$DOMAIN"
```

## 4. SSH: только ключи, без root

```bash
sudo cp server/ssh/10-kodoutra.conf /etc/ssh/sshd_config.d/
sudo sshd -t && sudo systemctl reload ssh
```

Проверка в новом окне:

- `ssh deploy@IP_СЕРВЕРА` пускает;
- `ssh root@IP_СЕРВЕРА` получает отказ (`Permission denied`).

## 5. Фаервол

Открыты только SSH, HTTP и HTTPS:

```bash
sudo apt install -y ufw
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow OpenSSH
sudo ufw allow 80,443/tcp
sudo ufw enable
sudo ufw status verbose
```

## 6. Пакеты

```bash
sudo apt install -y nginx mariadb-server \
  php-fpm php-cli php-mysql php-xml php-mbstring php-zip php-gd php-intl php-curl \
  certbot apache2-utils unzip
PHPV=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
echo "PHP $PHPV"
```

`apache2-utils` нужен только ради команды `htpasswd`, сам Apache не ставится.

## 7. MariaDB

```bash
sudo cp server/mariadb/99-kodoutra.cnf /etc/mysql/mariadb.conf.d/
sudo systemctl restart mariadb
sudo mariadb-secure-installation    # удалить анонимных пользователей и тестовую базу, запретить удалённый вход root
```

Две базы и два пользователя: у каждого сайта свой доступ только к своей базе.

```bash
P_PROD=$(openssl rand -base64 24)
P_TEST=$(openssl rand -base64 24)
sudo mariadb <<SQL
CREATE DATABASE kodoutra      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE kodoutra_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kodoutra'@'localhost'      IDENTIFIED BY '${P_PROD}';
CREATE USER 'kodoutra_test'@'localhost' IDENTIFIED BY '${P_TEST}';
GRANT ALL PRIVILEGES ON kodoutra.*      TO 'kodoutra'@'localhost';
GRANT ALL PRIVILEGES ON kodoutra_test.* TO 'kodoutra_test'@'localhost';
SQL
echo "Пароль базы kodoutra:      $P_PROD"
echo "Пароль базы kodoutra_test: $P_TEST"
```

> ⚠ Сохраните оба пароля в менеджер паролей. В файлы и в репозиторий их не записываем: на сервере они будут только в `configuration.php` сайтов.

Проверка: `sudo ss -tlnp | grep 3306` показывает `127.0.0.1:3306`, а не `0.0.0.0`.

## 8. Пользователи и папки сайтов

```bash
for S in kodoutra kodoutra-test; do
  sudo useradd --system --home-dir /var/www/$S --shell /usr/sbin/nologin $S
  sudo install -d -o $S -g www-data -m 750 /var/www/$S/public
  sudo install -d -o $S -g $S -m 700 /var/www/$S/tmp /var/www/$S/logs
done
```

- `public`: файлы сайта. Владелец пользователь сайта (PHP может записывать), группа `www-data` (nginx может читать).
- `tmp` и `logs` лежат вне `public`, поэтому из браузера недоступны.

## 9. PHP-FPM

```bash
sudo cp server/php/kodoutra.conf server/php/kodoutra-test.conf /etc/php/$PHPV/fpm/pool.d/
sudo php-fpm$PHPV -t
sudo systemctl restart php$PHPV-fpm
ls -l /run/php/        # должны появиться kodoutra.sock и kodoutra-test.sock
```

## 10. nginx и сертификат

Сначала только порт 80, чтобы получить сертификат:

```bash
sudo cp server/nginx/conf.d/kodoutra-global.conf /etc/nginx/conf.d/
sudo cp server/nginx/snippets/kodoutra-*.conf /etc/nginx/snippets/
sudo cp server/nginx/sites-available/kodoutra-*.conf /etc/nginx/sites-available/
sudo sed -i "s/kodoutra\.example/$DOMAIN/g" \
  /etc/nginx/sites-available/kodoutra-*.conf /etc/nginx/snippets/kodoutra-ssl.conf
sudo install -d /var/www/letsencrypt
sudo rm -f /etc/nginx/sites-enabled/default
sudo ln -s /etc/nginx/sites-available/kodoutra-80.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Сертификат на домен, www и тестовый поддомен (certbot спросит почту и попросит принять условия Let's Encrypt):

```bash
sudo certbot certonly --webroot -w /var/www/letsencrypt \
  -d $DOMAIN -d www.$DOMAIN -d test.$DOMAIN \
  --deploy-hook "systemctl reload nginx"
sudo certbot renew --dry-run           # проверка автопродления
systemctl list-timers | grep certbot   # таймер продления уже включён пакетом
```

Пароли nginx: один для входа в `/administrator/`, второй для всего тестового сайта.

```bash
sudo htpasswd -c /etc/nginx/kodoutra-admin.htpasswd ИМЯ
sudo htpasswd -c /etc/nginx/kodoutra-test.htpasswd ИМЯ
sudo chown root:www-data /etc/nginx/kodoutra-*.htpasswd
sudo chmod 640 /etc/nginx/kodoutra-*.htpasswd
```

Включаем HTTPS:

```bash
sudo ln -s /etc/nginx/sites-available/kodoutra-443.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

На Debian 13 `nginx -t` может предупредить, что `listen ... http2` устарел. Это не ошибка, конфиг рабочий.

## 11. Joomla

Архив Joomla («Full Package» с <https://downloads.joomla.org>) либо уже загружен через FileZilla в `/home/deploy/`, либо скачивается прямо на сервер.

```bash
# Вариант А: архив загружен через FileZilla.
# Копируем в /tmp: в домашнюю папку deploy пользователь сайта заглянуть не может.
install -m 644 ~/Joomla_*-Full_Package.zip /tmp/joomla.zip

# Вариант Б: скачать на сервер
# wget -O /tmp/joomla.zip "ССЫЛКА_НА_FULL_PACKAGE.zip"

sudo -u kodoutra unzip -q /tmp/joomla.zip -d /var/www/kodoutra/public
rm /tmp/joomla.zip
```

Дальше установка в браузере: [docs/02-joomla.md](02-joomla.md).

После установки выставляем права:

```bash
# Без cd: у deploy нет доступа в папку сайта, и cd не сработает.
# Тогда команды с «.» выполнятся в домашней папке и испортят права на ~/.ssh.
P=/var/www/kodoutra/public
sudo chown -R kodoutra:www-data $P
sudo find $P -type d -exec chmod 750 {} +
sudo find $P -type f -exec chmod 640 {} +
sudo chmod 600 $P/configuration.php
sudo test -d $P/installation && echo "installation ещё есть!" || echo "installation удалена"
```

## 12. Скрипты бэкапа и расписание

```bash
cd ~/kodoutra
sudo install -d /usr/local/lib/kodoutra
sudo install -m 644 server/scripts/kodoutra-dbconf.php /usr/local/lib/kodoutra/
sudo install -m 750 server/scripts/kodoutra-backup.sh server/scripts/kodoutra-restore.sh /usr/local/sbin/
sudo cp server/systemd/kodoutra-backup.service server/systemd/kodoutra-backup.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now kodoutra-backup.timer
```

Подробно: [docs/03-backup.md](03-backup.md).

## 13. Проверка автозапуска

```bash
systemctl is-enabled nginx mariadb php$PHPV-fpm kodoutra-backup.timer certbot.timer
sudo reboot
```

После перезагрузки сайт открывается без ручных действий.

## Где что лежит на сервере

| Что | Где |
|---|---|
| Файлы сайтов | `/var/www/kodoutra/public`, `/var/www/kodoutra-test/public` |
| Временные файлы и журналы PHP | `/var/www/<сайт>/tmp`, `/var/www/<сайт>/logs` |
| nginx | `/etc/nginx/sites-available/kodoutra-*.conf`, `/etc/nginx/snippets/kodoutra-*.conf`, `/etc/nginx/conf.d/kodoutra-global.conf` |
| Журналы nginx | `/var/log/nginx/kodoutra*.log` |
| PHP-FPM | `/etc/php/<версия>/fpm/pool.d/kodoutra*.conf` |
| MariaDB | `/etc/mysql/mariadb.conf.d/99-kodoutra.cnf` |
| SSH | `/etc/ssh/sshd_config.d/10-kodoutra.conf` |
| Сертификаты | `/etc/letsencrypt/live/<домен>/` |
| Скрипты бэкапа | `/usr/local/sbin/kodoutra-*.sh`, `/usr/local/lib/kodoutra/` |
| Бэкапы | `/var/backups/kodoutra/` |
| Расписание | `/etc/systemd/system/kodoutra-backup.*` |
