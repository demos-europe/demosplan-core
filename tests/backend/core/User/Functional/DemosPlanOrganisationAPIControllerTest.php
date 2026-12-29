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

use DemosEurope\DemosplanAddon\Contracts\ApiRequest\ApiResourceServiceInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaStatusInCustomerInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaTypeInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use DemosEurope\DemosplanAddon\Contracts\PermissionsInterface;
use demosplan\DemosPlanCoreBundle\Controller\User\DemosPlanOrganisationAPIController;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\CustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\OrgaStatusInCustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\OrgaTypeFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\Customer;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Exception\AccessDeniedException;
use demosplan\DemosPlanCoreBundle\Logic\User\CurrentUserService;
use demosplan\DemosPlanCoreBundle\Logic\User\CustomerHandler;
use demosplan\DemosPlanCoreBundle\Logic\User\OrgaHandler;
use demosplan\DemosPlanCoreBundle\Logic\User\OrgaService;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\FunctionalTestCase;

use function Zenstruck\Foundry\Persistence\save;

class DemosPlanOrganisationAPIControllerTest extends FunctionalTestCase
{
    protected ?DemosPlanOrganisationAPIController $sut = null;

    private ?ReflectionMethod $getAvailableOrgaRoles = null;

    private ?Customer $customer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = $this->getContainer()->get(DemosPlanOrganisationAPIController::class);

        $this->getAvailableOrgaRoles = new ReflectionMethod($this->sut, 'getAvailableOrgaRoles');
        $this->getAvailableOrgaRoles->setAccessible(true);

        $this->customer = CustomerFactory::createOne(['subdomain' => 'organisation-api-test-'.uniqid()]);
    }

    public function testIncludesPrivatePlanningAgencyForAcceptedPlanningAgency(): void
    {
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::PLANNING_AGENCY);

        self::assertContainsRoleCode(RoleInterface::PRIVATE_PLANNING_AGENCY, $this->invokeGetAvailableOrgaRoles($orga));
    }

    public function testIncludesPlanningAgencyAdminForAcceptedMunicipality(): void
    {
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::MUNICIPALITY);

        self::assertContainsRoleCode(RoleInterface::PLANNING_AGENCY_ADMIN, $this->invokeGetAvailableOrgaRoles($orga));
    }

    public function testIncludesHearingAuthorityAdminForAcceptedHearingAuthorityAgency(): void
    {
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::HEARING_AUTHORITY_AGENCY);

        self::assertContainsRoleCode(RoleInterface::HEARING_AUTHORITY_ADMIN, $this->invokeGetAvailableOrgaRoles($orga));
    }

    public function testIgnoresTypesAcceptedInOtherCustomers(): void
    {
        $otherCustomer = CustomerFactory::createOne(['subdomain' => 'organisation-api-other-'.uniqid()]);
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::HEARING_AUTHORITY_AGENCY, $otherCustomer);

        self::assertSame([], $this->invokeGetAvailableOrgaRoles($orga));
    }

    public function testGetOrgaOfCurrentCustomerReturnsOrgaOfCurrentCustomer(): void
    {
        $currentCustomer = $this->getContainer()->get(CustomerHandler::class)->getCurrentCustomer();
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::MUNICIPALITY, $currentCustomer);

        self::assertSame($orga->getId(), $this->invokeGetOrgaOfCurrentCustomer($orga->getId())->getId());
    }

    public function testGetOrgaOfCurrentCustomerDeniesOrgaOfOtherCustomer(): void
    {
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::MUNICIPALITY);

        $this->expectException(AccessDeniedException::class);
        $this->invokeGetOrgaOfCurrentCustomer($orga->getId());
    }

    public function testGetOrgaOfCurrentCustomerDeniesUnknownOrga(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->invokeGetOrgaOfCurrentCustomer('00000000-0000-0000-0000-000000000000');
    }

    public function testGetActionReturnsOrgaOfCurrentCustomerWithAreaOrganisations(): void
    {
        $this->loginTestUser();
        $this->enablePermissions(['area_organisations']);
        $currentCustomer = $this->getContainer()->get(CustomerHandler::class)->getCurrentCustomer();
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::MUNICIPALITY, $currentCustomer);

        $response = $this->invokeGetAction($orga->getId());

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString($orga->getId(), (string) $response->getContent());
    }

    public function testGetActionDeniesForeignOrgaWithoutAreaOrganisations(): void
    {
        $this->loginTestUser();
        $this->disablePermissions(['area_organisations', 'area_manage_orgas', 'area_manage_orgas_all']);
        $currentCustomer = $this->getContainer()->get(CustomerHandler::class)->getCurrentCustomer();
        $orga = $this->acceptOrgaAsType(OrgaTypeInterface::MUNICIPALITY, $currentCustomer);

        self::assertNotSame(200, $this->invokeGetAction($orga->getId())->getStatusCode());
    }

    private function invokeGetAction(string $orgaId): Response
    {
        $container = $this->getContainer();
        $requestStack = new RequestStack();
        $requestStack->push(new Request());
        $this->sut->setupApiController($requestStack, $container->get(ApiResourceServiceInterface::class));

        return $this->sut->getAction(
            $container->get(CurrentUserService::class),
            $container->get(CustomerHandler::class),
            $container->get(OrgaHandler::class),
            $container->get(OrgaService::class),
            $container->get(PermissionsInterface::class),
            $orgaId
        );
    }

    private function invokeGetOrgaOfCurrentCustomer(string $orgaId): Orga
    {
        $method = new ReflectionMethod($this->sut, 'getOrgaOfCurrentCustomer');
        $method->setAccessible(true);
        $container = $this->getContainer();

        return $method->invoke(
            $this->sut,
            $container->get(CustomerHandler::class),
            $container->get(OrgaService::class),
            $container->get(CurrentUserService::class),
            $orgaId
        );
    }

    private static function assertContainsRoleCode(string $roleCode, array $roles): void
    {
        $roleCodes = array_map(static fn (Role $role): string => $role->getCode(), $roles);
        self::assertContains($roleCode, $roleCodes);
    }

    private function invokeGetAvailableOrgaRoles(Orga $orga): array
    {
        return $this->getAvailableOrgaRoles->invoke($this->sut, $orga, $this->customer);
    }

    private function acceptOrgaAsType(string $orgaTypeName, ?Customer $customer = null): Orga
    {
        $orgaType = OrgaTypeFactory::createOne(['name' => $orgaTypeName]);
        $orga = OrgaFactory::createOne(['deleted' => false]);
        $status = OrgaStatusInCustomerFactory::createOne([
            'orga'     => $orga,
            'customer' => $customer ?? $this->customer,
            'orgaType' => $orgaType,
            'status'   => OrgaStatusInCustomerInterface::STATUS_ACCEPTED,
        ]);
        $orga->addStatusInCustomer($status);
        save($orga);

        return $orga;
    }
}
