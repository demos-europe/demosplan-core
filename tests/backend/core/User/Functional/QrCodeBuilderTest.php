<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\User\Functional;

use Endroid\QrCode\Builder\BuilderInterface;
use Tests\Base\FunctionalTestCase;

class QrCodeBuilderTest extends FunctionalTestCase
{
    /** @var BuilderInterface|null */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(BuilderInterface::class);
    }

    public function testBuildsPngForTotpSetupWithTheConfiguredDefaults(): void
    {
        $result = $this->sut->build(
            validateResult: true,
            data: 'otpauth://totp/demosplan:user?secret=JBSWY3DPEHPK3PXP',
            size: 200,
            margin: 20,
        );

        self::assertSame('image/png', $result->getMimeType());
        self::assertStringStartsWith("\x89PNG", $result->getString());
    }
}
