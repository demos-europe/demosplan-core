<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi;

use DemosEurope\DemosplanAddon\Contracts\Entities\StatementAttachmentInterface;
use demosplan\DemosPlanCoreBundle\Api\SourceStatementAttachment\SourceStatementAttachmentResource;
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\Entity\File;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\StatementAttachment;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;

/**
 * The SourceStatementAttachment resource is only reachable as a relationship of a statement, never directly.
 */
class SourceStatementAttachmentResourceApiTest extends AbstractApiTest
{
    protected function getAdditionalHeaders(string $jwtToken, ?Procedure $procedure): array
    {
        $headers = [];
        if (null !== $procedure) {
            $headers['HTTP_X_DEMOSPLAN_PROCEDURE_ID'] = $procedure->getId();
        }

        return $headers;
    }

    protected function getServerParameters(): array
    {
        return ['HTTP_ACCEPT' => 'application/vnd.api+json'];
    }

    public function testResourceIsRegisteredWithNotExposedRoute(): void
    {
        $route = self::getContainer()->get('router')->getRouteCollection()->get('_api_/3.0/SourceStatementAttachment/{id}_get');

        self::assertNotNull($route);
        self::assertSame('api_platform.action.not_exposed', $route->getDefault('_controller'));
    }

    public function testDirectGetIsNotExposed(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $user = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $this->enablePermissions(['area_admin_statement_list', 'feature_read_source_statement_via_api']);
        $this->client->loginUser($user, 'main');

        $response = $this->sendRequest(
            '/api/3.0/SourceStatementAttachment/00000000-0000-4000-8000-000000000000',
            'GET',
            $user,
            $procedure
        );

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testFromEntityMapsIdAndFile(): void
    {
        $file = new File();
        $file->setIdent('11111111-1111-4111-8111-111111111111');
        $file->setHash('abc123');
        $attachment = new StatementAttachment();
        $attachment->setId('22222222-2222-4222-8222-222222222222');
        $attachment->setFile($file);

        $resource = SourceStatementAttachmentResource::fromEntity($attachment);

        self::assertSame('22222222-2222-4222-8222-222222222222', $resource->id);
        self::assertSame('11111111-1111-4111-8111-111111111111', $resource->file?->id);
        self::assertSame('abc123', $resource->file?->hash);
        self::assertSame(StatementAttachmentInterface::SOURCE_STATEMENT, $resource->attachmentType);
    }
}
