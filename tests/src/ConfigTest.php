<?php

declare(strict_types=1);

namespace Nip\DebugBar\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Class ConfigTest
 * @package Nip\DebugBar\Tests
 */
class ConfigTest extends AbstractTest
{
    #[DataProvider('dataEnabled')]
    public function testEnabled(array $env, $expected)
    {
        $server = $_SERVER;
        unset($_SERVER['DEBUGBAR_ENABLED'], $_SERVER['APP_DEBUG']);
        $_SERVER = $env + $_SERVER;

        try {
            $config = require dirname(__DIR__, 2) . '/config/debugbar.php';
        } finally {
            $_SERVER = $server;
        }

        self::assertEquals($expected, $config['enabled']);
    }

    public static function dataEnabled(): array
    {
        return [
            'nothing set' => [[], false],
            'APP_DEBUG on' => [['APP_DEBUG' => 'true'], true],
            'APP_DEBUG as Symfony writes it' => [['APP_DEBUG' => '1'], true],
            'APP_DEBUG off' => [['APP_DEBUG' => 'false'], false],
            'DEBUGBAR_ENABLED off wins' => [['DEBUGBAR_ENABLED' => 'false', 'APP_DEBUG' => 'true'], false],
            'DEBUGBAR_ENABLED on wins' => [['DEBUGBAR_ENABLED' => 'true', 'APP_DEBUG' => 'false'], true],
        ];
    }
}
