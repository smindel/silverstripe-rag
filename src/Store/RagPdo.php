<?php

namespace Smindel\Silverstripe\Rag\Store;

use PDO;
use SilverStripe\Core\Environment;

class RagPdo extends PDO
{
    public function __construct($host = null, $port = null, $name = null, $user = null, $pass = null, $conf = null)
    {
        $host ??= Environment::getEnv('SS_DATABASE_SERVER') ?: 'localhost';
        $port ??= Environment::getEnv('SS_DATABASE_PORT') ?: 3306;
        $name ??= Environment::getEnv('SS_DATABASE_CHOOSE_NAME') ? 'SS_' . str_replace('.', '', basename(BASE_PATH ?? '')) : Environment::getEnv('SS_DATABASE_NAME');
        $user ??= Environment::getEnv('SS_DATABASE_USERNAME');
        $pass ??= Environment::getEnv('SS_DATABASE_PASSWORD');
        $conf ??= [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Needed so LIMIT :k binds as a real integer rather than a
            // quoted string, which MariaDB rejects.
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        parent::__construct("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, $conf);
    }
}