<?php

/**
 * Сборка установочного пакета Joomla.
 *
 * Запуск из корня репозитория:  php tools/build.php
 * Результат:                    dist/pkg_kodoutra-<версия>.zip
 *
 * Скрипт упаковывает каждое расширение из extensions/ в свой zip,
 * кладёт их в общий пакет и проверяет, что версии везде совпадают.
 */

declare(strict_types=1);

$root      = dirname(__DIR__);
$extDir    = $root . '/extensions';
$distDir   = $root . '/dist';
$buildDir  = $distDir . '/build';

// Расширение => файл манифеста внутри его папки
$extensions = [
    'com_kodoutra'          => 'kodoutra.xml',
    'mod_kodoutra_register' => 'mod_kodoutra_register.xml',
    'mod_kodoutra_timer'    => 'mod_kodoutra_timer.xml',
    'tpl_kodoutra'          => 'templateDetails.xml',
];

function fail(string $message): never
{
    fwrite(STDERR, "Ошибка: {$message}\n");
    exit(1);
}

function readVersion(string $manifest): string
{
    $xml = @simplexml_load_file($manifest);

    if ($xml === false || trim((string) $xml->version) === '') {
        fail("не удалось прочитать версию из {$manifest}");
    }

    return trim((string) $xml->version);
}

/** Все файлы папки с путями относительно неё (через «/», в стабильном порядке). */
function listFiles(string $dir): array
{
    $files    = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $relative         = substr($file->getPathname(), strlen($dir) + 1);
            $files[str_replace('\\', '/', $relative)] = $file->getPathname();
        }
    }

    ksort($files);

    return $files;
}

/** Создаёт zip. Работает и с расширением zip, и без него (через PharData). */
function makeZip(string $target, array $files): void
{
    if (is_file($target)) {
        unlink($target);
    }

    if (class_exists(ZipArchive::class)) {
        $zip = new ZipArchive();

        if ($zip->open($target, ZipArchive::CREATE) !== true) {
            fail("не удалось создать {$target}");
        }

        foreach ($files as $name => $path) {
            $zip->addFile($path, $name);
        }

        $zip->close();

        return;
    }

    $zip = new PharData($target, 0, null, Phar::ZIP);

    foreach ($files as $name => $path) {
        $zip->addFile($path, $name);
    }

    $zip->compressFiles(Phar::GZ);
    unset($zip);
}

function removeDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($dir);
}

$version = readVersion($extDir . '/pkg_kodoutra.xml');

foreach ($extensions as $name => $manifest) {
    $extVersion = readVersion("{$extDir}/{$name}/{$manifest}");

    if ($extVersion !== $version) {
        fail("версия {$name} ({$extVersion}) не совпадает с версией пакета ({$version})");
    }
}

removeDir($buildDir);
mkdir($buildDir . '/packages', 0777, true);

$packageFiles = ['pkg_kodoutra.xml' => $extDir . '/pkg_kodoutra.xml'];

foreach (array_keys($extensions) as $name) {
    $zipPath = "{$buildDir}/packages/{$name}.zip";
    makeZip($zipPath, listFiles("{$extDir}/{$name}"));
    $packageFiles["packages/{$name}.zip"] = $zipPath;
    echo "  + {$name}.zip\n";
}

$result = "{$distDir}/pkg_kodoutra-{$version}.zip";
makeZip($result, $packageFiles);
removeDir($buildDir);

printf("Готово: %s (%.1f КБ)\n", $result, filesize($result) / 1024);
