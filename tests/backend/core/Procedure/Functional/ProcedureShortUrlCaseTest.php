<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Procedure\Functional;

use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;

class ProcedureShortUrlCaseTest extends AbstractApiTest
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->enablePermissions(['area_demosplan']);
    }

    /**
     * @dataProvider shortUrlPrefixProvider
     */
    public function testShortUrlPrefixInAnyCaseRedirectsToLowercaseShortUrl(string $prefix): void
    {
        $this->client->request('GET', "/$prefix/EXAMPLE123");

        self::assertResponseStatusCodeSame(Response::HTTP_MOVED_PERMANENTLY);
        self::assertResponseRedirects('/plan/EXAMPLE123');
    }

    public static function shortUrlPrefixProvider(): array
    {
        return [['Plan'], ['PLAN'], ['pLaN']];
    }

    public function testLowercaseShortUrlIsNotRedirectedToItself(): void
    {
        $this->client->request('GET', '/plan/EXAMPLE123');

        self::assertNotSame('/plan/EXAMPLE123', $this->client->getResponse()->headers->get('Location'));
    }

    protected function getServerParameters(): array
    {
        return [];
    }
}
