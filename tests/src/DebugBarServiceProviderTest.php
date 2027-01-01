<?php

namespace Nip\DebugBar\Tests;

use Nip\Config\Config;
use Nip\Container\Container;
use Nip\DebugBar\DebugBarServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Class DebugBarServiceProviderTest
 * @package Nip\DebugBar\Tests
 */
class DebugBarServiceProviderTest extends AbstractTest
{
    #[DataProvider('dataBoot')]
    public function testBoot(array $config, $times)
    {
        $container = new Container();
        $container->set('config', new Config($config));

        $provider = \Mockery::mock(DebugBarServiceProvider::class)->makePartial();
        $provider->shouldAllowMockingProtectedMethods();
        $provider->shouldReceive('getContainer')->andReturn($container);
        $provider->shouldReceive('bootDebugBar')->times($times);

        $provider->boot();
        self::assertCount(2, $provider->provides());
    }

    public static function dataBoot(): array
    {
        $debug = static fn ($value) => ['app' => ['debug' => $value]];
        $both = static fn ($enabled, $debug) => ['debugbar' => ['enabled' => $enabled], 'app' => ['debug' => $debug]];

        return [
            'no config' => [[], 0],
            'debug null' => [$debug(null), 0],
            'debug empty' => [$debug(''), 0],
            'debug "false"' => [$debug('false'), 0],
            'debug false' => [$debug(false), 0],
            'debug "true"' => [$debug('true'), 1],
            'debug true' => [$debug(true), 1],
            'debug 1' => [$debug(1), 1],
            'debug "1"' => [$debug('1'), 1],
            'enabled null follows debug on' => [$both(null, true), 1],
            'enabled null follows debug off' => [$both(null, false), 0],
            'enabled false wins over debug' => [$both(false, true), 0],
            'enabled "false" wins over debug' => [$both('false', true), 0],
            'enabled true wins over debug' => [$both(true, false), 1],
        ];
    }
}
