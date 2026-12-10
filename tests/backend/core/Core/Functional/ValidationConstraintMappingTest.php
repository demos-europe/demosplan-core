<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Functional;

use DemosEurope\DemosplanAddon\Contracts\Entities\ProcedureInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementInterface;
use demosplan\DemosPlanCoreBundle\Constraint\AllRolesInGroupPresentConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ClaimConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ConsistentAnonymousOrgaConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ConsistentOriginalStatementConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\CorrectDateOrderConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\DateInFutureConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ExclusiveProcedureOrProcedureTypeConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\FormDefinitionConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\IsNotOriginalStatementConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\IsOriginalStatementConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\IsValidStatementAttachmentType;
use demosplan\DemosPlanCoreBundle\Constraint\MatchingSubmitTypesConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\OriginalReferenceConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\PostcodeConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\PrePersistUniqueInternIdConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ProcedureAllowedSegmentsConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ProcedureInCoupleAlreadyUsedConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ProcedureMasterTemplateConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ProcedureTemplateConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ProcedureTypeConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\SimilarStatementSubmittersSameProcedureConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\StatementIdsInProcedureConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\UserWithMatchingDepartmentInOrgaConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\ValidCssVarsConstraint;
use demosplan\DemosPlanCoreBundle\Constraint\VideoFileConstraint;
use demosplan\DemosPlanCoreBundle\Entity\Branding;
use demosplan\DemosPlanCoreBundle\Entity\News\News;
use demosplan\DemosPlanCoreBundle\Entity\OriginalStatementAnonymization;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureBehaviorDefinition;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureCoupleToken;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureUiDefinition;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\StatementFormDefinition;
use demosplan\DemosPlanCoreBundle\Entity\Statement\ConsultationToken;
use demosplan\DemosPlanCoreBundle\Entity\Statement\DraftStatement;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Entity\Statement\StatementMeta;
use demosplan\DemosPlanCoreBundle\Entity\StatementAttachment;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Entity\Video;
use demosplan\DemosPlanCoreBundle\ValueObject\Statement\StatementIdsInProcedureVO;
use demosplan\DemosPlanCoreBundle\ValueObject\User\CustomerResourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Tests\Base\FunctionalTestCase;

class ValidationConstraintMappingTest extends FunctionalTestCase
{
    /** @var ValidatorInterface|null */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(ValidatorInterface::class);
    }

    /**
     * @return array<string, array{class-string, class-string<Constraint>, string|null, string}>
     */
    public static function mappedConstraintProvider(): array
    {
        return [
            'Branding::cssvars'                          => [Branding::class, ValidCssVarsConstraint::class, 'cssvars', Constraint::DEFAULT_GROUP],
            'CustomerResourceInterface::cssVars'         => [CustomerResourceInterface::class, ValidCssVarsConstraint::class, 'cssVars', Constraint::DEFAULT_GROUP],
            'News::roles'                                => [News::class, AllRolesInGroupPresentConstraint::class, 'roles', News::NEW_PROCEDURE_NEWS_VALIDATION_GROUP],
            'News::designatedSwitchDate'                 => [News::class, DateInFutureConstraint::class, 'designatedSwitchDate', News::NEW_PROCEDURE_NEWS_VALIDATION_GROUP],
            'OriginalStatementAnonymization::statement'  => [OriginalStatementAnonymization::class, IsOriginalStatementConstraint::class, 'statement', Constraint::DEFAULT_GROUP],
            'Procedure template'                         => [Procedure::class, ProcedureTemplateConstraint::class, null, ProcedureInterface::VALIDATION_GROUP_MANDATORY_PROCEDURE_TEMPLATE],
            'Procedure type'                             => [Procedure::class, ProcedureTypeConstraint::class, null, ProcedureInterface::VALIDATION_GROUP_MANDATORY_PROCEDURE_ALL_INCLUDED],
            'Procedure master template'                  => [Procedure::class, ProcedureMasterTemplateConstraint::class, null, ProcedureInterface::VALIDATION_GROUP_MANDATORY_PROCEDURE],
            'Procedure allowed segments'                 => [Procedure::class, ProcedureAllowedSegmentsConstraint::class, null, ProcedureInterface::VALIDATION_GROUP_MANDATORY_PROCEDURE],
            'ProcedureBehaviorDefinition'                => [ProcedureBehaviorDefinition::class, ExclusiveProcedureOrProcedureTypeConstraint::class, null, Constraint::DEFAULT_GROUP],
            'ProcedureUiDefinition'                      => [ProcedureUiDefinition::class, ExclusiveProcedureOrProcedureTypeConstraint::class, null, Constraint::DEFAULT_GROUP],
            'StatementFormDefinition'                    => [StatementFormDefinition::class, ExclusiveProcedureOrProcedureTypeConstraint::class, null, Constraint::DEFAULT_GROUP],
            'ProcedureCoupleToken'                       => [ProcedureCoupleToken::class, ProcedureInCoupleAlreadyUsedConstraint::class, null, Constraint::DEFAULT_GROUP],
            'ConsultationToken'                          => [ConsultationToken::class, ConsistentOriginalStatementConstraint::class, null, Constraint::DEFAULT_GROUP],
            'ConsultationToken::originalStatement'       => [ConsultationToken::class, IsOriginalStatementConstraint::class, 'originalStatement', Constraint::DEFAULT_GROUP],
            'ConsultationToken::statement'               => [ConsultationToken::class, IsNotOriginalStatementConstraint::class, 'statement', Constraint::DEFAULT_GROUP],
            'DraftStatement form definition'             => [DraftStatement::class, FormDefinitionConstraint::class, null, Constraint::DEFAULT_GROUP],
            'Statement claim'                            => [Statement::class, ClaimConstraint::class, null, Constraint::DEFAULT_GROUP],
            'Statement date order'                       => [Statement::class, CorrectDateOrderConstraint::class, null, StatementInterface::IMPORT_VALIDATION],
            'Statement anonymous orga'                   => [Statement::class, ConsistentAnonymousOrgaConstraint::class, null, StatementInterface::IMPORT_VALIDATION],
            'Statement form definition'                  => [Statement::class, FormDefinitionConstraint::class, null, Constraint::DEFAULT_GROUP],
            'Statement submit types'                     => [Statement::class, MatchingSubmitTypesConstraint::class, null, StatementInterface::IMPORT_VALIDATION],
            'Statement original reference'               => [Statement::class, OriginalReferenceConstraint::class, null, Constraint::DEFAULT_GROUP],
            'Statement unique intern id'                 => [Statement::class, PrePersistUniqueInternIdConstraint::class, null, StatementInterface::IMPORT_VALIDATION],
            'Statement similar submitters'               => [Statement::class, SimilarStatementSubmittersSameProcedureConstraint::class, null, 'manual_create'],
            'StatementMeta::orgaPostalCode'              => [StatementMeta::class, PostcodeConstraint::class, 'orgaPostalCode', Statement::IMPORT_VALIDATION],
            'User department'                            => [User::class, UserWithMatchingDepartmentInOrgaConstraint::class, null, Constraint::DEFAULT_GROUP],
            'StatementAttachment::type'                  => [StatementAttachment::class, IsValidStatementAttachmentType::class, 'type', Constraint::DEFAULT_GROUP],
            'Video::file'                                => [Video::class, VideoFileConstraint::class, 'file', Constraint::DEFAULT_GROUP],
            'StatementIdsInProcedureVO'                  => [StatementIdsInProcedureVO::class, StatementIdsInProcedureConstraint::class, null, Constraint::DEFAULT_GROUP],
        ];
    }

    /**
     * @param class-string             $class
     * @param class-string<Constraint> $constraintClass
     */
    #[DataProvider('mappedConstraintProvider')]
    public function testConstraintIsMapped(string $class, string $constraintClass, ?string $property, string $group): void
    {
        $constraint = $this->findConstraint($class, $constraintClass, $property);

        self::assertInstanceOf($constraintClass, $constraint);
        self::assertContains($group, $constraint->groups);
    }

    public function testConstraintOptionsAreMapped(): void
    {
        $rolesConstraint = $this->findConstraint(News::class, AllRolesInGroupPresentConstraint::class, 'roles');
        self::assertInstanceOf(AllRolesInGroupPresentConstraint::class, $rolesConstraint);
        self::assertSame([Role::GLAUTH], $rolesConstraint->groupCodes);

        $statementIdsConstraint = $this->findConstraint(StatementIdsInProcedureVO::class, StatementIdsInProcedureConstraint::class, null);
        self::assertInstanceOf(StatementIdsInProcedureConstraint::class, $statementIdsConstraint);
        self::assertSame('statements.in.procedure.someNotFound', $statementIdsConstraint->getSomeNotFoundMessage());
        self::assertSame('statements.in.procedure.noneFound', $statementIdsConstraint->getNoneFoundMessage());
    }

    /**
     * @param class-string             $class
     * @param class-string<Constraint> $constraintClass
     */
    private function findConstraint(string $class, string $constraintClass, ?string $property): ?Constraint
    {
        // the validator only resolves interfaces that are already loaded
        interface_exists($class);

        $metadata = $this->sut->getMetadataFor($class);
        self::assertInstanceOf(ClassMetadata::class, $metadata);

        $constraints = null === $property
            ? $metadata->getConstraints()
            : array_merge(...array_map(
                static fn ($memberMetadata) => $memberMetadata->getConstraints(),
                $metadata->getPropertyMetadata($property)
            ));

        foreach ($constraints as $constraint) {
            if ($constraint instanceof $constraintClass) {
                return $constraint;
            }
        }

        return null;
    }
}
