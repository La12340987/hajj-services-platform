<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Core\Database;

class HealthController
{
    public function check(Request $request): Response
    {
        $dbConnected = Database::isConnected();
        $dbVersion = Database::getServerVersion();
        $config = require dirname(__DIR__) . '/config/app.php';

        $season = function_exists('get_current_hajj_season')
            ? get_current_hajj_season()
            : ($config['current_season'] ?? 2027);

        $seasonHijri = function_exists('get_current_hajj_season_hijri')
            ? get_current_hajj_season_hijri()
            : '1448هـ';

        $data = [
            'status' => $dbConnected ? 'healthy' : 'degraded',
            'app_name' => $config['name'],
            'environment' => $config['env'],
            'php_version' => PHP_VERSION,
            'current_season' => $season,
            'current_season_hijri' => $seasonHijri,
            'hajj_season' => $season,
            'hajj_season_hijri' => $seasonHijri,
            'database' => [
                'connected' => $dbConnected,
                'driver' => 'mysql',
                'server_version' => $dbVersion
            ]
        ];

        $statusCode = $dbConnected ? 200 : 503;
        return json_success($data, $dbConnected ? 'System is fully operational' : 'Database connection unavailable', $statusCode);
    }
}
