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

use demosplan\DemosPlanCoreBundle\Api\Claim\ClaimResource;
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;

/**
 * The Claim resource is only reachable as a relationship of other resources, never directly.
 */
class ClaimResourceApiTest extends AbstractApiTest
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
        $route = self::getContainer()->get('router')->getRouteCollection()->get('_api_/3.0/Claim/{id}_get');

        self::assertNotNull($route);
        self::assertSame('api_platform.action.not_exposed', $route->getDefault('_controller'));
    }

    public function testDirectGetIsNotExposed(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $user = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $this->enablePermissions(['area_admin_statement_list']);
        $this->client->loginUser($user, 'main');

        $response = $this->sendRequest(
            '/api/3.0/Claim/'.$user->getId(),
            'GET',
            $user,
            $procedure
        );

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testFromEntityUsesNameAndOrgaName(): void
    {
        $user = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);

        $resource = ClaimResource::fromEntity($user);

        self::assertSame($user->getId(), $resource->id);
        self::assertSame($user->getName(), $resource->name);
        self::assertSame($user->getOrgaName(), $resource->orgaName);
        self::assertNotSame('', $resource->orgaName);
    }

    public function testFromEntityWithoutOrganisationHasEmptyOrgaName(): void
    {
        $user = new User();
        $user->setId('11111111-1111-4111-8111-111111111111');
        $user->setFirstname('Ada');
        $user->setLastname('Lovelace');

        $resource = ClaimResource::fromEntity($user);

        self::assertSame('11111111-1111-4111-8111-111111111111', $resource->id);
        self::assertSame('Ada Lovelace', $resource->name);
        self::assertSame('', $resource->orgaName);
    }
}
