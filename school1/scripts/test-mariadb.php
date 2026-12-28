<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

$app = dirname(__DIR__);
require $app.'/vendor/autoload.php';

$password = getenv('MERIDIAN_TEST_DB_PASSWORD');
if ($password === false || $password === '') {
    fwrite(STDERR, "Set MERIDIAN_TEST_DB_PASSWORD for a disposable MariaDB 11.8 server on 127.0.0.1:33306.\n");
    exit(1);
}

$server = new PDO('mysql:host=127.0.0.1;port=33306', 'root', $password, [PDO::ATTR_TIMEOUT => 5]);
if (! preg_match('/^11\.8\.\d+-MariaDB/', $server->query('SELECT VERSION()')->fetchColumn())) {
    fwrite(STDERR, "The disposable server must run MariaDB 11.8 LTS.\n");
    exit(1);
}

$configuration = new DOMDocument;
$configuration->load($app.'/phpunit.xml', LIBXML_NONET);
$xpath = new DOMXPath($configuration);
$configuration->documentElement->setAttribute('bootstrap', $app.'/vendor/autoload.php');
$configuration->documentElement->removeAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'noNamespaceSchemaLocation');
foreach ($xpath->query('//directory') as $directory) {
    $directory->textContent = $app.'/'.$directory->textContent;
}
foreach ($xpath->query('//env[@name="DB_CONNECTION" or @name="DB_DATABASE"]') as $setting) {
    $setting->parentNode->removeChild($setting);
}
$temp = tempnam(sys_get_temp_dir(), 'meridian-phpunit-');
$configuration->save($temp);

$createSchema = function () use ($server): string {
    $name = 'meridian_ci_'.bin2hex(random_bytes(6));
    $server->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    return $name;
};

$phpunit = function (string $schema, array $options) use ($app, $temp, $password): Process {
    return new Process([
        PHP_BINARY, $app.'/vendor/phpunit/phpunit/phpunit', '--configuration', $temp,
        '--do-not-cache-result', '--colors=never', '--fail-on-deprecation', ...$options,
    ], $app, [
        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '33306',
        'DB_USERNAME' => 'root', 'DB_PASSWORD' => $password, 'DB_DATABASE' => $schema, 'DB_URL' => '',
        'DB_SOCKET' => '', 'MERIDIAN_TEST_SCHEMA' => $schema,
    ], timeout: 240);
};

try {
    $primary = $createSchema();
    $listing = $phpunit($primary, ['--list-tests', '--group', 'schema'])->mustRun()->getOutput();
    preg_match_all('/^\s*-\s+([^\r\n]+::test_\w+)\s*$/m', $listing, $matches);
    if ($matches[1] === []) {
        throw new RuntimeException('No isolated schema tests were discovered.');
    }

    $stream = fn (string $type, string $output) => fwrite($type === Process::ERR ? STDERR : STDOUT, $output);
    $phpunit($primary, ['--exclude-group', 'schema'])->mustRun($stream);
    foreach ($matches[1] as $test) {
        $phpunit($createSchema(), ['--group', 'schema', '--filter', '/^'.preg_quote($test, '/').'$/'])->mustRun($stream);
    }
} finally {
    unlink($temp);
}
