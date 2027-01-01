<?php

namespace Nip\DebugBar\Tests\Middleware;

use Nip\DebugBar\BaseDebugBar;
use Nip\DebugBar\Middleware\DebugbarMiddleware;
use Nip\DebugBar\Tests\AbstractTest;
use Nip\Http\Response\JsonResponse;
use Nip\Http\Response\Response;
use Nip\Http\ServerMiddleware\Dispatcher;
use Nyholm\Psr7\Response as PsrResponse;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

/**
 * Class DebugbarMiddlewareTest
 * @package Nip\DebugBar\Tests\Middleware
 */
class DebugbarMiddlewareTest extends AbstractTest
{
    public function testDebugNotEnabled()
    {
        $debugbar = new BaseDebugBar();

        $dispatcher = new Dispatcher(
            [
                new DebugbarMiddleware($debugbar),
                function () {
                    $response = new Response();
                    $response->setContent('test');
                    return $response;
                },
            ]
        );

        /** @var Response $response */
        $response = $dispatcher->dispatch(new ServerRequest('GET', '/'));

        self::assertInstanceOf(Response::class, $response);
        self::assertSame('test', $response->getContent());
    }

    public function testDebugEnabled()
    {
        $debugbar = new BaseDebugBar();
        $debugbar->enable();

        $dispatcher = new Dispatcher(
            [
                new DebugbarMiddleware($debugbar),
                function () {
                    $response = new Response();
                    $response->setContent('test');
                    return $response;
                },
            ]
        );

        /** @var Response $response */
        $response = $dispatcher->dispatch(new ServerRequest('GET', '/'));

        self::assertInstanceOf(Response::class, $response);

        $content = $response->getContent();
        self::assertStringStartsWith('<body>test</body>', $content);
        self::assertStringContainsString('phpdebugbar', $content);
        self::assertStringNotContainsString('jQuery', $content);
        self::assertStringNotContainsString('cdnjs.cloudflare.com', $content);

        $renderer = $debugbar->getJavascriptRenderer();
        self::assertSame(1, substr_count($content, $renderer->dumpCssAssets(null, false)));
        self::assertSame(1, substr_count($content, $renderer->dumpJsAssets(null, false)));
    }

    #[DataProvider('dataResponsesWithoutDebugBar')]
    public function testResponseIsNotChanged(ResponseInterface $response, string $body)
    {
        $debugbar = new BaseDebugBar();
        $debugbar->enable();
        $request = new ServerRequest('GET', '/');

        self::assertSame($response, $debugbar->modifyResponse($request, $response));

        $dispatcher = new Dispatcher([new DebugbarMiddleware($debugbar), static fn () => $response]);
        $result = $dispatcher->dispatch($request);

        self::assertSame($response->getStatusCode(), $result->getStatusCode());
        self::assertSame($response->getHeaderLine('Location'), $result->getHeaderLine('Location'));
        self::assertSame($body, (string) $result->getBody());
    }

    public static function dataResponsesWithoutDebugBar(): array
    {
        return [
            'PSR-7 redirect' => [new PsrResponse(302, ['Location' => '/login']), ''],
            'PSR-7 page' => [new PsrResponse(200, [], 'test'), 'test'],
            'JSON' => [new JsonResponse(['a' => 1]), '{"a":1}'],
        ];
    }

    public function testModifyResponseReturnsThePage()
    {
        $debugbar = new BaseDebugBar();
        $debugbar->enable();
        $response = new Response('test');

        self::assertSame($response, $debugbar->modifyResponse(new ServerRequest('GET', '/'), $response));
        self::assertStringContainsString('phpdebugbar', $response->getContent());
    }
}
