<?php

/**
 * Достаёт доступ к базе из configuration.php Joomla.
 *
 * Файл читается как ТЕКСТ и не выполняется: скрипты бэкапа работают от root,
 * а configuration.php может изменить сайт. Выполнять его от root было бы опасно.
 *
 * Использование:
 *   php kodoutra-dbconf.php <configuration.php> cnf     -> файл настроек клиента MariaDB ([client] user, password)
 *   php kodoutra-dbconf.php <configuration.php> db      -> имя базы
 *   php kodoutra-dbconf.php <configuration.php> prefix  -> префикс таблиц
 *
 * Куда: /usr/local/lib/kodoutra/kodoutra-dbconf.php
 */

declare(strict_types=1);

$file = $argv[1] ?? '';
$mode = $argv[2] ?? '';

if (!is_file($file) || !in_array($mode, ['cnf', 'db', 'prefix'], true)) {
    fwrite(STDERR, "Использование: php kodoutra-dbconf.php <configuration.php> cnf|db|prefix\n");
    exit(2);
}

$source = (string) file_get_contents($file);

/** Значение вида: public $key = '...'; Как в PHP: в одинарных кавычках особые только \\ и \' */
$read = static function (string $key) use ($source): string {
    $pattern = '/public\s+\$' . preg_quote($key, '/') . '\s*=\s*\'((?:[^\'\\\\]|\\\\.)*)\'\s*;/';

    if (!preg_match($pattern, $source, $match)) {
        fwrite(STDERR, "В configuration.php не найден параметр {$key}\n");
        exit(1);
    }

    return (string) preg_replace('/\\\\([\\\\\'])/', '$1', $match[1]);
};

/** Значение для файла настроек MariaDB в кавычках */
$quote = static fn (string $value): string => '"' . addcslashes($value, "\\\"") . '"';

switch ($mode) {
    case 'db':
        echo $read('db'), "\n";
        break;

    case 'prefix':
        echo $read('dbprefix'), "\n";
        break;

    case 'cnf':
        $host = $read('host');

        echo "[client]\n";
        echo 'user=', $quote($read('user')), "\n";
        echo 'password=', $quote($read('password')), "\n";

        // localhost = подключение через сокет, его и так используют по умолчанию
        if ($host !== '' && $host !== 'localhost') {
            echo 'host=', $quote($host), "\n";
        }
        break;
}
