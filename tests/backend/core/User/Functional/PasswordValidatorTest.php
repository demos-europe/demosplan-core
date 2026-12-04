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

use demosplan\DemosPlanCoreBundle\Validator\PasswordValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Base\FunctionalTestCase;

class PasswordValidatorTest extends FunctionalTestCase
{
    /** @var PasswordValidator|null */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(PasswordValidator::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function weakPasswordProvider(): array
    {
        return [
            'too short'          => ['Ab1'],
            'no numbers'         => ['Abcdefghij'],
            'no case difference' => ['abcdefgh12'],
            'no letters'         => ['1234567890'],
        ];
    }

    #[DataProvider('weakPasswordProvider')]
    public function testRejectsWeakPassword(string $password): void
    {
        self::assertGreaterThan(0, $this->sut->validate($password)->count());
    }

    public function testAcceptsStrongPassword(): void
    {
        self::assertCount(0, $this->sut->validate('Abcdefgh1234'));
    }
}
