<?php
declare(strict_types=1);

/**
 * Plantilla de configuración del sistema.
 * El instalador (install.php) genera config/config.php automáticamente.
 */
return [
    'app' => [
        'name'         => 'SelfDiscovery Tests',
        'url'          => 'http://localhost/tests',
        'base_path'    => '/tests', // '' si está en la raíz del dominio
        'env'          => 'production', // 'production' o 'development'
        'debug'        => false,
        'timezone'     => 'UTC',
        'default_lang' => 'en',
        'key'          => 'CHANGE_ME_TO_64_HEX_CHARACTERS_GENERATED_BY_INSTALLER',
        'trusted_proxies' => ['127.0.0.1', '::1'],
    ],
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'tests_platform',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
];

