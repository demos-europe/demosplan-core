<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Statement\Functional;

use DemosEurope\DemosplanAddon\Contracts\PermissionsInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Exception\TagImportValidationException;
use demosplan\DemosPlanCoreBundle\Logger\PiiAwareLogger;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\ProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\Statement\TagImportAssigneeResolver;
use demosplan\DemosPlanCoreBundle\Repository\UserRepository;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\Base\FunctionalTestCase;

/**
 * Tests {@see TagImportAssigneeResolver} with the real class and a real {@see UserRepository}.
 */
class TagImportAssigneeResolverTest extends FunctionalTestCase
{
    private const PROCEDURE_ID = 'procedure-id';
    private const AUTHORIZED_EMAIL = 'authorized.user@example.com';
    private const UNAUTHORIZED_EMAIL = 'unauthorized.user@example.com';
    private const UNKNOWN_EMAIL = 'nobody@example.com';

    private ?TagImportAssigneeResolver $sut = null;
    private (MockObject&PermissionsInterface)|null $permissions = null;
    private (MockObject&PiiAwareLogger)|null $piiLogger = null;
    private (MockObject&ProcedureService)|null $procedureService = null;
    private ?User $authorizedUser = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorizedUser = UserFactory::createOne(['email' => self::AUTHORIZED_EMAIL]);
        UserFactory::createOne(['email' => self::UNAUTHORIZED_EMAIL]);

        $this->permissions = $this->createMock(PermissionsInterface::class);
        $this->permissions->method('hasPermission')->willReturn(true);
        $this->piiLogger = $this->createMock(PiiAwareLogger::class);
        $this->procedureService = $this->createMock(ProcedureService::class);
        $this->procedureService->method('getAuthorizedUsers')->willReturn(collect([$this->authorizedUser]));

        $this->sut = new TagImportAssigneeResolver(
            $this->permissions,
            $this->piiLogger,
            $this->procedureService,
            self::getContainer()->get(UserRepository::class)
        );
    }

    public function testAuthorizedEmailIsResolvedCaseInsensitive(): void
    {
        $rows = [$this->createRow(strtoupper(' '.self::AUTHORIZED_EMAIL.' '), 2)];

        $assignees = $this->sut->resolveAssignees($rows, self::PROCEDURE_ID);

        self::assertSame([0 => $this->authorizedUser], $assignees);
    }

    public function testEmptyAssigneeIsValidAndResolvesNoUser(): void
    {
        $rows = [$this->createRow('', 2), $this->createRow('  ', 3), ['topic' => 'T', 'tag' => 'a']];
        $this->piiLogger->expects(self::never())->method('error');
        // The column is optional, so the authorized users must not be loaded without any assignee
        $this->procedureService->expects(self::never())->method('getAuthorizedUsers');

        $assignees = $this->sut->resolveAssignees($rows, self::PROCEDURE_ID);

        self::assertSame([], $assignees);
    }

    public function testUnknownEmailFailsAndIsLoggedAsInvalid(): void
    {
        $this->piiLogger->expects(self::once())->method('error')->with(
            self::anything(),
            self::callback(static fn (array $context): bool => 'invalid' === $context['reason']
                && self::UNKNOWN_EMAIL === $context['pii']['email']
                && 5 === $context['rowNumber']
                && self::PROCEDURE_ID === $context['procedureId'])
        );

        try {
            $this->sut->resolveAssignees([$this->createRow(self::UNKNOWN_EMAIL, 5)], self::PROCEDURE_ID);
            self::fail('Expected a TagImportValidationException');
        } catch (TagImportValidationException $exception) {
            self::assertSame([5], $exception->getRowNumbers());
        }
    }

    public function testExistingButUnauthorizedUserFailsAndIsLoggedAsNotAuthorized(): void
    {
        $this->piiLogger->expects(self::once())->method('error')->with(
            self::anything(),
            self::callback(static fn (array $context): bool => 'not_authorized' === $context['reason'])
        );

        $this->expectException(TagImportValidationException::class);

        $this->sut->resolveAssignees([$this->createRow(self::UNAUTHORIZED_EMAIL, 2)], self::PROCEDURE_ID);
    }

    public function testAllInvalidRowsAreCollectedAndValidRowsDoNotMaskThem(): void
    {
        $rows = [
            $this->createRow(self::UNKNOWN_EMAIL, 2),
            $this->createRow(self::AUTHORIZED_EMAIL, 3),
            $this->createRow(self::UNAUTHORIZED_EMAIL, 4),
            $this->createRow('not an email', 6),
        ];

        try {
            $this->sut->resolveAssignees($rows, self::PROCEDURE_ID);
            self::fail('Expected a TagImportValidationException');
        } catch (TagImportValidationException $exception) {
            self::assertSame([2, 4, 6], $exception->getRowNumbers());
        }
    }

    public function testRowNumberFallsBackToListPositionShiftedByHeader(): void
    {
        $rows = [
            ['topic' => 'T', 'tag' => 'a', 'assignee' => ''],
            ['topic' => 'T', 'tag' => 'b', 'assignee' => self::UNKNOWN_EMAIL],
        ];

        try {
            $this->sut->resolveAssignees($rows, self::PROCEDURE_ID);
            self::fail('Expected a TagImportValidationException');
        } catch (TagImportValidationException $exception) {
            // Position 1 in the list is the 3rd row of the spreadsheet (header = row 1)
            self::assertSame([3], $exception->getRowNumbers());
        }
    }

    public function testAssigneesAreIgnoredWithoutPermission(): void
    {
        $permissions = $this->createMock(PermissionsInterface::class);
        $permissions->method('hasPermission')->with('feature_tag_default_assignee')->willReturn(false);
        $this->piiLogger->expects(self::never())->method('error');
        $sut = new TagImportAssigneeResolver(
            $permissions,
            $this->piiLogger,
            $this->procedureService,
            self::getContainer()->get(UserRepository::class)
        );

        $assignees = $sut->resolveAssignees([$this->createRow(self::UNKNOWN_EMAIL, 2)], self::PROCEDURE_ID);

        self::assertSame([], $assignees);
    }

    /**
     * @return array<string, mixed>
     */
    private function createRow(string $assignee, int $rowNumber): array
    {
        return [
            'topic'          => 'Topic',
            'tag'            => 'Tag',
            'assignee'       => $assignee,
            'useBoilerplate' => false,
            'boilerplate'    => '',
            'rowNumber'      => $rowNumber,
        ];
    }
}
