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

use DemosEurope\DemosplanAddon\Contracts\Config\GlobalConfigInterface;
use demosplan\DemosPlanCoreBundle\Logic\JwtRouter;
use demosplan\DemosPlanCoreBundle\Logic\Router;
use demosplan\DemosPlanCoreBundle\Repository\ProcedureRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;

class JwtRouterTest extends TestCase
{
    private const PROCEDURE_ID = '6b0a2f86-6a3e-4d3a-9a39-0c1e1d6f0b11';
    private const SHORT_URL = 'shortUrl2027';
    private const JWT = 'jwt-for-ai-api-user';

    /** @var array<string, mixed>|null */
    private ?array $symfonyRouterParameters = null;

    /** @var list<string> */
    private array $shortUrlLookups = [];

    private RequestContext $context;

    private ?JwtRouter $sut = null;

    protected function setUp(): void
    {
        parent::setUp();

        $globalConfig = $this->createMock(GlobalConfigInterface::class);
        $globalConfig->method('getUrlScheme')->willReturn('https');
        $globalConfig->method('getUrlPathPrefix')->willReturn('');

        $procedureRepository = $this->createMock(ProcedureRepository::class);
        $procedureRepository->method('findShortUrlById')->willReturnCallback(
            function (string $procedureId): string {
                $this->shortUrlLookups[] = $procedureId;

                return self::PROCEDURE_ID === $procedureId ? self::SHORT_URL : '';
            }
        );

        $this->context = new RequestContext();

        $symfonyRouter = $this->createMock(RouterInterface::class);
        $symfonyRouter->method('generate')->willReturnCallback(
            function (string $name, array $parameters): string {
                $this->symfonyRouterParameters = $parameters;

                return 'https://host.example/api/ai/file/'.$parameters['procedureId'].'/hash?jwt='.$parameters['jwt'];
            }
        );
        $symfonyRouter->method('setContext')->willReturnCallback(
            function (RequestContext $context): void {
                $this->context = $context;
            }
        );
        $symfonyRouter->method('getContext')->willReturnCallback(fn (): RequestContext => $this->context);

        $jwtManager = $this->createMock(JWTTokenManagerInterface::class);
        $jwtManager->method('create')->willReturn(self::JWT);

        $applicationRouter = new Router($globalConfig, $procedureRepository, $symfonyRouter);
        $this->sut = new JwtRouter($jwtManager, $applicationRouter);
    }

    public function testProcedureIdIsConvertedToItsShortUrlOnlyOnce(): void
    {
        $url = $this->sut->generate('core_file_procedure_api_ai', ['procedureId' => self::PROCEDURE_ID, 'hash' => 'hash']);

        self::assertSame('https://host.example/api/ai/file/'.self::SHORT_URL.'/hash?jwt='.self::JWT, $url);
        self::assertSame(self::SHORT_URL, $this->symfonyRouterParameters['procedureId']);
        self::assertSame([self::PROCEDURE_ID], $this->shortUrlLookups);
    }

    public function testKeepsAGivenJwt(): void
    {
        $this->sut->generate('core_file_procedure_api_ai', ['procedureId' => self::PROCEDURE_ID, 'jwt' => 'given']);

        self::assertSame('given', $this->symfonyRouterParameters['jwt']);
    }

    public function testDelegatesTheRequestContext(): void
    {
        $context = new RequestContext('', 'GET', 'host.example', 'https');
        $this->sut->setContext($context);

        self::assertSame('host.example', $this->sut->getContext()->getHost());
    }
}
