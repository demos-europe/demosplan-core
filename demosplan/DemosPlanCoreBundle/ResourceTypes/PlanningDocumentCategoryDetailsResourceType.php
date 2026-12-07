<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\ResourceTypes;

use demosplan\DemosPlanCoreBundle\Entity\Document\Elements;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\ApiRequest\ResourceType\DplanResourceType;
use demosplan\DemosPlanCoreBundle\Logic\ProcedureAccessEvaluator;
use demosplan\DemosPlanCoreBundle\ResourceConfigBuilder\PlaningDocumentCategoryResourceConfigBuilder;
use EDT\JsonApi\ResourceConfig\Builder\ResourceConfigBuilderInterface;
use EDT\PathBuilding\End;
use EDT\Querying\Contracts\PathException;

/**
 * This ResourceType can be used to retrieve information from the Elements of the
 * current procedure, including elements hidden from the admin list.
 *
 * Note: If you need access to only visible elements, you can use the
 * {@link PlanningDocumentCategoryResourceType}.
 *
 * @template-extends DplanResourceType<Elements>
 *
 * @property-read End                   $deleted
 * @property-read End                   $enabled
 * @property-read ProcedureResourceType $procedure
 */
class PlanningDocumentCategoryDetailsResourceType extends DplanResourceType
{
    public function __construct(private readonly ProcedureAccessEvaluator $procedureAccessEvaluator)
    {
    }

    protected function getProperties(): ResourceConfigBuilderInterface
    {
        $planningDocumentCategoryTitleConfig = $this->getConfig(PlaningDocumentCategoryResourceConfigBuilder::class);
        $planningDocumentCategoryTitleConfig->id->setReadableByPath();
        $planningDocumentCategoryTitleConfig->title->setReadableByPath();
        $planningDocumentCategoryTitleConfig->procedure->setRelationshipType($this->resourceTypeStore->getProcedureResourceType())->setFilterable();
        $planningDocumentCategoryTitleConfig->paragraphs->setRelationshipType($this->resourceTypeStore->getParagraphResourceType())
            ->setReadableByPath();
        $planningDocumentCategoryTitleConfig->documents->setRelationshipType($this->resourceTypeStore->getSingleDocumentResourceType())
            ->setReadableByPath();

        return $planningDocumentCategoryTitleConfig;
    }

    /**
     * @throws PathException
     */
    protected function getAccessConditions(): array
    {
        $procedure = $this->currentProcedureService->getProcedure();
        if (!$procedure instanceof Procedure) {
            return [$this->conditionFactory->false()];
        }

        /** @var User $user */
        $user = $this->currentUser->getUser();

        $procedureCondition = $this->conditionFactory->propertyHasValue($procedure->getId(), $this->procedure->id);
        if ($this->procedureAccessEvaluator->isOwningProcedure($user, $procedure)) {
            return [$procedureCondition];
        }

        return [
            $procedureCondition,
            $this->conditionFactory->propertyHasValue(false, $this->deleted),
            $this->conditionFactory->propertyHasValue(true, $this->enabled),
        ];
    }

    public static function getName(): string
    {
        return 'ElementsDetails';
    }

    public function getEntityClass(): string
    {
        return Elements::class;
    }

    public function isAvailable(): bool
    {
        return true;
    }
}
