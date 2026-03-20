<?php

// Archivo de configuración de la aplicación
// Retorna los parámetros para conectar a la base y configurar el comportamiento

declare(strict_types=1);

return [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('DB_PORT') ?: '3306',
    'db_name' => getenv('DB_NAME') ?: 'url_shortener',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_pass' => getenv('DB_PASS') ?: '',
    // Optional override. If empty, the app auto-detects the URL to /public.
    'base_url' => getenv('BASE_URL') ?: '',
    'ip_country_url' => getenv('IP_COUNTRY_URL') ?: 'https://ipapi.co/%s/country/',
];
