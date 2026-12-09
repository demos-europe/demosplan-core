<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi\Statement;

use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\CustomFields\CustomFieldConfigurationFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\CustomFields\CustomFieldConfiguration;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\SegmentCustomFieldTestTrait;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

/**
 * The `customField[<fieldId>][]=<optionId>` filter of GET /api/3.0/Statement. It is the filter of the
 * segment list, which asks for the permission of the statement custom fields here.
 */
class StatementCollectionCustomFieldFilterApiTest extends AbstractApiTest
{
    use SegmentCustomFieldTestTrait;
    use StatementSegmentApiTestTrait;

    private const PERMISSIONS = ['feature_json_api_statement', 'field_statements_custom_fields'];

    public function testFiltersByAnySelectedOption(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $field = $this->createStatementCustomField($procedure);
        [$high, $medium, $low] = $this->getOptionIds($field);
        $highStatement = $this->createStatement($procedure, [$field->getId() => $high]);
        $mediumStatement = $this->createStatement($procedure, [$field->getId() => $medium]);
        $this->createStatement($procedure, [$field->getId() => $low]);
        $this->createStatement($procedure);

        self::assertSame(
            [$highStatement->getId()],
            $this->requestIds($procedure, "customField[{$field->getId()}][]=$high")
        );
        self::assertEqualsCanonicalizing(
            [$highStatement->getId(), $mediumStatement->getId()],
            $this->requestIds($procedure, "customField[{$field->getId()}][]=$high&customField[{$field->getId()}][]=$medium")
        );
    }

    /**
     * The permission of the segment custom fields does not allow to filter statements.
     */
    public function testSelectionIsIgnoredWithoutThePermissionForStatements(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $field = $this->createStatementCustomField($procedure);
        [$high, $medium] = $this->getOptionIds($field);
        $highStatement = $this->createStatement($procedure, [$field->getId() => $high]);
        $mediumStatement = $this->createStatement($procedure, [$field->getId() => $medium]);

        $ids = $this->requestIds(
            $procedure,
            "customField[{$field->getId()}][]=$high",
            ['feature_json_api_statement', 'field_segments_custom_fields']
        );

        self::assertEqualsCanonicalizing([$highStatement->getId(), $mediumStatement->getId()], $ids);
    }

    public function testRejectsAnOptionOfAnotherField(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $priority = $this->createStatementCustomField($procedure);
        $topic = $this->createStatementCustomField($procedure, 'Topic', ['Noise']);
        [$noise] = $this->getOptionIds($topic);

        $response = $this->sendSegmentRequest(
            "/api/3.0/Statement?customField[{$priority->getId()}][]=$noise",
            $procedure,
            self::PERMISSIONS
        );

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    /**
     * @param list<string> $optionLabels
     */
    private function createStatementCustomField(Procedure $procedure, string $name = 'Priority', array $optionLabels = ['High', 'Medium', 'Low']): CustomFieldConfiguration
    {
        return CustomFieldConfigurationFactory::new()
            ->withRelatedProcedure($procedure)
            ->withRelatedTargetEntity('STATEMENT')
            ->asRadioButton($name, options: $optionLabels)
            ->create()
            ->_real();
    }

    /**
     * @param array<string, string> $valuesByFieldId
     */
    private function createStatement(Procedure $procedure, array $valuesByFieldId = []): Statement
    {
        return StatementFactory::createOne([
            'procedure'    => $procedure,
            'original'     => StatementFactory::createOne(['procedure' => $procedure]),
            'customFields' => [] === $valuesByFieldId ? null : $this->buildCustomFieldValues($valuesByFieldId),
        ])->_real();
    }

    /**
     * @param list<string> $permissions
     *
     * @return list<string>
     */
    private function requestIds(Procedure $procedure, string $query, array $permissions = self::PERMISSIONS): array
    {
        $response = $this->sendSegmentRequest('/api/3.0/Statement?'.$query, $procedure, $permissions);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), $response->getContent());

        return array_column(Json::decodeToArray($response->getContent())['data'], 'id');
    }
}
