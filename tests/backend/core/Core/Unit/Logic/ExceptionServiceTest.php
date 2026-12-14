<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Unit\Logic;

use DemosEurope\DemosplanAddon\Contracts\MessageBagInterface;
use demosplan\DemosPlanCoreBundle\Exception\AccessDeniedException;
use demosplan\DemosPlanCoreBundle\Logic\ExceptionService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\RouterInterface;
use Throwable;

class ExceptionServiceTest extends TestCase
{
    private ?ExceptionService $sut = null;

    protected function setUp(): void
    {
        parent::setUp();

        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/verfahren/example/public/detail'));

        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/'.$route.'?'.http_build_query($parameters)
        );

        $this->sut = new ExceptionService(
            $requestStack,
            $router,
            $this->createMock(MessageBagInterface::class),
            $this->createMock(LoggerInterface::class)
        );
    }

    #[DataProvider('accessDeniedProvider')]
    public function testAccessDeniedRedirectsToAccessDeniedNotice(Throwable $exception): void
    {
        // Act
        $response = $this->sut->handleError($exception);

        // Assert
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/core_home?status=accessdenied', $response->getTargetUrl());
        self::assertSame([], $response->headers->getCookies());
    }

    public static function accessDeniedProvider(): array
    {
        $accessDenied = new AccessDeniedException('denied');

        return [
            'access denied'                         => [$accessDenied],
            'access denied wrapped by the firewall' => [new AccessDeniedHttpException('denied', $accessDenied)],
        ];
    }

    public function testOtherErrorsRedirectToErrorPage(): void
    {
        // Act
        $response = $this->sut->handleError(new RuntimeException('failure'));

        // Assert
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/core_500?', $response->getTargetUrl());
    }
}
