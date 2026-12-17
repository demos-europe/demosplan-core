<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Controller\User;

use DemosEurope\DemosplanAddon\Contracts\Config\GlobalConfigInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\CustomerInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaStatusInCustomerInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaTypeInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use DemosEurope\DemosplanAddon\Contracts\Logger\ApiLoggerInterface;
use DemosEurope\DemosplanAddon\Contracts\MessageBagInterface;
use DemosEurope\DemosplanAddon\Contracts\PermissionsInterface;
use DemosEurope\DemosplanAddon\Controller\APIController;
use DemosEurope\DemosplanAddon\Logic\ApiRequest\TopLevel;
use DemosEurope\DemosplanAddon\Response\APIResponse;
use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\Attribute\DplanPermissions;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\OrgaStatusInCustomer;
use demosplan\DemosPlanCoreBundle\Event\User\NewOrgaCreatedEvent;
use demosplan\DemosPlanCoreBundle\Event\User\OrgaAdminEditedEvent;
use demosplan\DemosPlanCoreBundle\Exception\AccessDeniedException;
use demosplan\DemosPlanCoreBundle\Exception\BadRequestException;
use demosplan\DemosPlanCoreBundle\Exception\InvalidArgumentException;
use demosplan\DemosPlanCoreBundle\Exception\MessageBagException;
use demosplan\DemosPlanCoreBundle\Exception\NullPointerException;
use demosplan\DemosPlanCoreBundle\Exception\OrgaNotFoundException;
use demosplan\DemosPlanCoreBundle\Logic\JsonApiPaginationParser;
use demosplan\DemosPlanCoreBundle\Logic\Permission\AccessControlService;
use demosplan\DemosPlanCoreBundle\Logic\Permission\UserAccessControlService;
use demosplan\DemosPlanCoreBundle\Logic\User\CurrentUserService;
use demosplan\DemosPlanCoreBundle\Logic\User\CustomerHandler;
use demosplan\DemosPlanCoreBundle\Logic\User\OrgaHandler;
use demosplan\DemosPlanCoreBundle\Logic\User\OrgaService;
use demosplan\DemosPlanCoreBundle\Logic\User\RoleHandler;
use demosplan\DemosPlanCoreBundle\Logic\User\UserHandler;
use demosplan\DemosPlanCoreBundle\ResourceTypes\OrgaResourceType;
use demosplan\DemosPlanCoreBundle\Traits\CanTransformRequestVariablesTrait;
use demosplan\DemosPlanCoreBundle\Utilities\DemosPlanPaginator;
use EDT\JsonApi\RequestHandling\MessageFormatter;
use EDT\JsonApi\RequestHandling\PaginatorFactory;
use EDT\JsonApi\Validation\FieldsValidator;
use EDT\Wrapping\TypeProviders\PrefilledTypeProvider;
use EDT\Wrapping\Utilities\SchemaPathProcessor;
use Exception;
use League\Fractal\Resource\Collection;
use Pagerfanta\Adapter\ArrayAdapter;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use UnexpectedValueException;
use Webmozart\Assert\Assert;

class DemosPlanOrganisationAPIController extends APIController
{
    use CanTransformRequestVariablesTrait;

    public function __construct(ApiLoggerInterface $apiLogger,
        PrefilledTypeProvider $resourceTypeProvider,
        FieldsValidator $fieldsValidator,
        private readonly TranslatorInterface $translator,
        LoggerInterface $logger,
        GlobalConfigInterface $globalConfig,
        MessageBagInterface $messageBag,
        SchemaPathProcessor $schemaPathProcessor,
        MessageFormatter $messageFormatter,
        private readonly RoleHandler $roleHandler,
    ) {
        parent::__construct($apiLogger, $resourceTypeProvider, $fieldsValidator, $translator, $logger, $globalConfig, $messageBag, $schemaPathProcessor, $messageFormatter);
    }

    /**
     * Get organisation by ID.
     */
    #[DplanPermissions('feature_orga_get')]
    #[Route(path: '/api/1.0/Orga/{id}', name: 'dplan_api_orga_get', options: ['expose' => true], methods: ['GET'])]
    public function getAction(
        CurrentUserService $currentUser,
        CustomerHandler $customerHandler,
        OrgaHandler $orgaHandler,
        OrgaService $orgaService,
        PermissionsInterface $permissions,
        string $id,
    ): APIResponse {
        try {
            if ($permissions->hasPermissions(['area_manage_orgas', 'area_manage_orgas_all'], 'OR')) {
                $organization = $orgaHandler->getOrga($id);
            } elseif ($permissions->hasPermission('feature_orga_get_all_of_customer')) {
                $organization = $this->getOrgaOfCurrentCustomer($customerHandler, $orgaService, $currentUser, $id);
            } else {
                $user = $currentUser->getUser();
                $organization = $user->getOrga();
                if (!$organization instanceof Orga || $organization->getId() !== $id) {
                    throw AccessDeniedException::missingPermission('area_manage_orgas_all', $user);
                }
            }

            if ($organization instanceof Orga) {
                $item = $this->resourceService->makeItemOfResource($organization, OrgaResourceType::getName());

                return $this->renderResource($item);
            }

            throw OrgaNotFoundException::createFromId($id);
        } catch (Exception $e) {
            $this->logger->warning('', [$e]);

            return $this->handleApiError($e);
        }
    }

    /**
     * Only organisations registered in the current customer are accessible.
     */
    private function getOrgaOfCurrentCustomer(
        CustomerHandler $customerHandler,
        OrgaService $orgaService,
        CurrentUserService $currentUser,
        string $id,
    ): Orga {
        $orga = $orgaService->getOrga($id);
        $currentCustomerId = $customerHandler->getCurrentCustomer()->getId();

        if ($orga instanceof Orga
            && !$orga->isDeleted()
            && $orga->getCustomers()->exists(
                static fn (int $key, CustomerInterface $customer): bool => $customer->getId() === $currentCustomerId
            )
        ) {
            return $orga;
        }

        throw AccessDeniedException::missingPermission('feature_orga_get_all_of_customer', $currentUser->getUser());
    }

    /**
     * List organizations, depending on permissions.
     */
    #[DplanPermissions('feature_organisation_user_list')]
    #[Route(path: '/api/1.0/organisation', name: 'dplan_api_organisation_list', options: ['expose' => true], methods: ['GET'])]
    public function list(
        CustomerHandler $customerHandler,
        OrgaResourceType $orgaResourceType,
        OrgaService $orgaService,
        PaginatorFactory $paginatorFactory,
        PermissionsInterface $permissions,
        Request $request,
        CurrentUserService $currentUser,
        JsonApiPaginationParser $paginationParser,
    ): APIResponse {
        try {
            if (false === $permissions->hasPermissions(
                ['area_organisations_view_of_customer', 'area_manage_orgas_all'],
                'OR'
            )) {
                // The orgalist is required. If it's not loaded, there's no point in having this route.
                throw new AccessDeniedException('User has no access rights to get $orgalist.');
            }

            $currentCustomer = $customerHandler->getCurrentCustomer();
            $currentUserOrga = $currentUser->getUser()->getOrga();
            Assert::notNull($currentUserOrga);

            $orgaList = $permissions->hasPermission('feature_organisation_own_users_list') ?
                [$currentUserOrga] : $orgaService->getOrgasInCustomer($currentCustomer);

            $filter = $request->query->has('filter') ? $request->query->get('filter') : [];
            $filterRegisterStatus = $filter['registerStatus'] ?? '';
            $orgaSubdomain = $currentCustomer->getSubdomain();
            if (OrgaStatusInCustomerInterface::STATUS_PENDING === $filterRegisterStatus) {
                $orgaList = $this->getPendingOrgas($orgaList, $orgaSubdomain);
            } else {
                // consider a rejected or accepted orga (considering their status for different orga types and subdomains)
                $orgaList = $this->getRegisteredOrgas($orgaList, $orgaSubdomain);
            }
            $filterNameContains = $this->getFilterOrgaNameContains($filter);
            if ('' !== $filterNameContains) {
                $orgaList = array_filter(
                    $orgaList,
                    static fn (Orga $orga) => false !== stripos((string) $orga->getName(), (string) $filterNameContains)
                );
            }

            // pagination
            $pagination = $paginationParser->parseApiPaginationProfile(
                $this->request->query->all('page'),
                $this->request->query->get('sort', ''),
                $this->request->query->get('size', '10')
            );

            $adapter = new ArrayAdapter($orgaList);
            $paginator = new DemosPlanPaginator($adapter);
            $paginator->setCurrentPage($pagination->getNumber());
            $paginator->setMaxPerPage($pagination->getSize());

            $collection = new Collection($paginator, $orgaResourceType->getTransformer(), $orgaResourceType::getName());
            $paginatorAdapter = $paginatorFactory->createPaginatorAdapter($paginator, $request);
            $collection->setPaginator($paginatorAdapter);

            return $this->renderResource($collection);
        } catch (Exception $e) {
            return $this->handleApiError($e);
        }
    }

    /**
     * Method to get the filter to return only Orgas whoses' name include the received string.
     * If no filter to be applied will return an empty string.
     *
     * @return mixed|string
     */
    private function getFilterOrgaNameContains(array $filter)
    {
        $filterPath = $filter['namefilter']['condition']['path'] ?? '';
        $filterOperator = $filter['namefilter']['condition']['operator'] ?? '';
        $filterValue = $filter['namefilter']['condition']['value'] ?? '';

        if ('name' === $filterPath && 'contains' === $filterOperator && '' !== $filterValue) {
            return $filterValue;
        }

        return '';
    }

    /**
     * Given a list of orgas returns those which are in a pending status for the given subdomain.
     * If no subdomain is provided then all of them will be checked.
     */
    private function getPendingOrgas(array $orgas, string $currentSubdomain = ''): array
    {
        $pendingOrgas = [];
        /** @var Orga $orga */
        foreach ($orgas as $orga) {
            if ($this->isOrgaPendingActivation($orga, $currentSubdomain)) {
                $pendingOrgas[] = $orga;
            }
        }

        return $pendingOrgas;
    }

    /**
     * Given a list of orgas returns those which are not anymore pending for the given subdomain.
     * If no subdomain is provided then all of them will be checked.
     */
    private function getRegisteredOrgas(array $orgas, string $currentSubdomain = ''): array
    {
        $registeredOrgas = [];
        /** @var Orga $orga */
        foreach ($orgas as $orga) {
            if ($this->isOrgaRegistered($orga, $currentSubdomain)) {
                $registeredOrgas[] = $orga;
            }
        }

        return $registeredOrgas;
    }

    /**
     * Given an orga checks whether in the given subdomain none of its orgatype status is set to 'pending'.
     * If no subdomain is provided then all of them will be checked.
     */
    private function isOrgaRegistered(Orga $orga, string $orgaSubdomain = ''): bool
    {
        $pendingStatus = OrgaStatusInCustomer::STATUS_PENDING;
        $orgaStatusInCustomers = $orga->getStatusInCustomers();
        $isRegistered = true;
        $orgaTypesInSubdomain = 0;
        /** @var OrgaStatusInCustomer $orgaStatusInCustomer */
        foreach ($orgaStatusInCustomers as $orgaStatusInCustomer) {
            $orgaTypeSubdomain = $orgaStatusInCustomer->getCustomer()->getSubdomain();
            $orgaTypeStatus = $orgaStatusInCustomer->getStatus();
            $isRegistered = $isRegistered && ($orgaTypeStatus !== $pendingStatus || $orgaTypeSubdomain !== $orgaSubdomain);
            if ($orgaTypeSubdomain === $orgaSubdomain || '' === $orgaSubdomain) {
                ++$orgaTypesInSubdomain;
            }
        }

        return $isRegistered && $orgaTypesInSubdomain > 0;
    }

    /**
     * Given an orga checks whether in the given subdomain is set as pending in any of its orgatypes.
     * If no subdomain is provided then all of them will be checked.
     */
    private function isOrgaPendingActivation(Orga $orga, string $orgaSubdomain = ''): bool
    {
        $isPending = false;
        $pendingStatus = OrgaStatusInCustomer::STATUS_PENDING;
        $orgaStatusInCustomers = $orga->getStatusInCustomers();
        /** @var OrgaStatusInCustomer $orgaStatusInCustomer */
        foreach ($orgaStatusInCustomers as $orgaStatusInCustomer) {
            $orgaTypeSubdomain = $orgaStatusInCustomer->getCustomer()->getSubdomain();
            $orgaTypeStatus = $orgaStatusInCustomer->getStatus();
            if ($orgaTypeStatus === $pendingStatus && ('' === $orgaSubdomain || $orgaTypeSubdomain === $orgaSubdomain)) {
                $isPending = true;
                break;
            }
        }

        return $isPending;
    }

    /**
     * This action DOES NOT delete an orga. Instead, it "wipes" it, which is our way of deleting.
     *
     * @see https://yaits.demos-deutschland.de/w/demosplan/functions/deletion_of_entity_objects/ delete entity objects
     */
    #[DplanPermissions('feature_orga_delete')]
    #[Route(path: '/api/1.0/organisation/{id}', name: 'organisation_delete', options: ['expose' => true], methods: ['DELETE'])]
    public function wipeOrga(UserHandler $userHandler, string $id): APIResponse
    {
        $orgaId = $id;
        try {
            $result = $userHandler->wipeOrganisationData($orgaId);

            if (is_array($result)) {
                // Handle errors here
                foreach ($result as $error) {
                    $this->messageBag->add('error', $error);
                }

                return $this->renderEmpty(Response::HTTP_UNAUTHORIZED);
            }
            // Handle successful wipe
            $this->messageBag->addChoice(
                'confirm',
                'confirm.orga.deleted',
                ['count' => 1]
            );

            return $this->renderEmpty();
        } catch (Exception $e) {
            return $this->handleApiError($e);
        }
    }

    /**
     * Applies an explicit org-wide procedure-creation toggle from the request payload.
     *
     * @return bool|null true when enabled, false when disabled, null when the payload did not touch it
     */
    private function applyProcedureCreationToggle(
        array $attributes,
        Orga $orga,
        PermissionsInterface $permissions,
        AccessControlService $accessControlPermission,
        UserAccessControlService $userAccessControlService,
        CustomerInterface $customer,
    ): ?bool {
        if (!array_key_exists('canCreateProcedures', $attributes)) {
            return null;
        }

        $availableOrgaRoles = $this->getAvailableOrgaRoles($orga, $customer);
        if ([] === $availableOrgaRoles) {
            $this->messageBag->add('warning', $this->translator->trans('warning.organisation.no_available_roles'));
            $this->logger->warning('No available roles for procedure creation permission for orga with id: ', [
                'orgaId' => $orga->getId(),
            ]);
        }

        if ([] === $availableOrgaRoles || !$permissions->hasPermission('feature_manage_procedure_creation_permission')) {
            return null;
        }

        $enable = true === $attributes['canCreateProcedures'];

        try {
            if ($enable) {
                $accessControlPermission->createPermissions(AccessControlService::CREATE_PROCEDURES_PERMISSION, $orga, $customer, $availableOrgaRoles);

                // Individual grants become redundant once every user with the role gets the permission orga-wide
                $userAccessControlService->removePermissionForUsersInOrga(
                    $orga,
                    $customer,
                    AccessControlService::CREATE_PROCEDURES_PERMISSION,
                    array_map(static fn (RoleInterface $role): string => $role->getCode(), $availableOrgaRoles)
                );
            } else {
                $accessControlPermission->removePermissions(AccessControlService::CREATE_PROCEDURES_PERMISSION, $orga, $customer, $availableOrgaRoles);
            }
        } catch (NullPointerException) {
            $this->logger->warning('Role was not found in Customer. Permission is not created', [
                'roleName'   => RoleInterface::PRIVATE_PLANNING_AGENCY,
                'permission' => AccessControlService::CREATE_PROCEDURES_PERMISSION,
            ]);

            return null;
        }

        return $enable;
    }

    /**
     * Roles the org-wide procedure-creation grant targets for the given customer. Access-control rows are
     * scoped per customer, so a type accepted in another customer must not contribute a role here.
     *
     * @return list<RoleInterface>
     */
    private function getAvailableOrgaRoles(Orga $preUpdateOrga, CustomerInterface $customer): array
    {
        $availableOrgaRoles = [];

        foreach ($preUpdateOrga->getStatusesInCustomer($customer) as $orgaStatusInCustomer) {
            if (OrgaStatusInCustomerInterface::STATUS_ACCEPTED === $orgaStatusInCustomer->getStatus()) {
                if (OrgaTypeInterface::PLANNING_AGENCY === $orgaStatusInCustomer->getOrgaType()->getName()) {
                    $availableOrgaRoles[] = $this->roleHandler->getRoleByCode(RoleInterface::PRIVATE_PLANNING_AGENCY);
                }

                if (OrgaTypeInterface::MUNICIPALITY === $orgaStatusInCustomer->getOrgaType()->getName()) {
                    $availableOrgaRoles[] = $this->roleHandler->getRoleByCode(RoleInterface::PLANNING_AGENCY_ADMIN);
                }

                if (OrgaTypeInterface::HEARING_AUTHORITY_AGENCY === $orgaStatusInCustomer->getOrgaType()->getName()) {
                    $availableOrgaRoles[] = $this->roleHandler->getRoleByCode(RoleInterface::HEARING_AUTHORITY_ADMIN);
                }
            }
        }

        return $availableOrgaRoles;
    }

    /**
     * Lists users who currently hold an individual (per-user) grant of the procedure-creation permission for
     * this orga, restricted to the roles the org-wide checkbox itself targets (see getAvailableOrgaRoles()).
     * Used by the frontend to warn an admin, before enabling the org-wide grant, that these individual
     * grants already exist and would become redundant.
     */
    #[DplanPermissions('feature_manage_procedure_creation_permission')]
    #[Route(path: '/api/1.0/organisation/{id}/procedure-creation-permission/individual-grants', name: 'dplan_api_organisation_procedure_creation_individual_grants', options: ['expose' => true], methods: ['GET'])]
    public function getIndividualProcedureCreationGrants(
        string $id,
        OrgaHandler $orgaHandler,
        CustomerHandler $customerHandler,
        UserAccessControlService $userAccessControlService,
    ): APIResponse {
        $orga = $orgaHandler->getOrga($id);
        if (!$orga instanceof Orga) {
            throw OrgaNotFoundException::createFromId($id);
        }

        $customer = $customerHandler->getCurrentCustomer();
        $roleCodes = array_map(
            static fn (RoleInterface $role): string => $role->getCode(),
            $this->getAvailableOrgaRoles($orga, $customer)
        );

        $users = $userAccessControlService->getUsersWithPermissionInOrga(
            $orga,
            $customer,
            AccessControlService::CREATE_PROCEDURES_PERMISSION,
            $roleCodes
        );

        $data = array_map(
            static fn (UserInterface $user): array => [
                'id'        => $user->getId(),
                'firstname' => $user->getFirstname(),
                'lastname'  => $user->getLastname(),
            ],
            $users
        );

        return new APIResponse(['data' => $data]);
    }

    /**
     * The create form always sends the flag; only the permission decides whether it is honored.
     */
    private function removeTwoFactorRequiredWithoutPermission(array $orgaDataArray, PermissionsInterface $permissions): array
    {
        if (!$permissions->hasPermission('field_organisation_two_factor_required')) {
            unset($orgaDataArray[Orga::TWO_FACTOR_REQUIRED]);
        }

        return $orgaDataArray;
    }

    /**
     * Creates a new Organisation.
     *
     * @throws MessageBagException
     */
    #[DplanPermissions('area_manage_orgas')]
    #[Route(path: '/api/1.0/organisation', name: 'organisation_create', options: ['expose' => true], methods: ['POST'])]
    public function createOrga(UserHandler $userHandler,
        CustomerHandler $customerHandler,
        PermissionsInterface $permissions,
        AccessControlService $accessControlPermission,
        EventDispatcherInterface $eventDispatcher): APIResponse
    {
        try {
            if (!$this->requestData instanceof TopLevel) {
                throw BadRequestException::normalizerFailed();
            }
            $resourceObject = $this->requestData->getObjectToCreate();
            $orgaDataArray = $userHandler->getOrgaArrayFromResourceObject($resourceObject);

            $orgaDataArray = $this->transformRequestVariables($orgaDataArray);
            // user who are allowed to add users may set their visibility
            $orgaDataArray['updateShowlist'] = true;

            $orgaDataArray = $this->removeTwoFactorRequiredWithoutPermission($orgaDataArray, $permissions);

            $orgaDataArray['customerSubdomain'] = $customerHandler->getCurrentCustomer()->getSubdomain();

            $newOrga = $userHandler->addOrga($orgaDataArray);

            // Fehlermeldung, Pflichtfelder
            if (is_array($newOrga) && array_key_exists('mandatoryfieldwarning', $newOrga)) {
                $this->messageBag->add('error', 'error.mandatoryfields');
                throw new InvalidArgumentException('Can\'t create orga since mandatory fields are missing.');
            }

            $availableOrgaRoles = $this->getAvailableOrgaRoles($newOrga, $customerHandler->getCurrentCustomer());

            if (array_key_exists('canCreateProcedures', $orgaDataArray) && [] === $availableOrgaRoles) {
                $this->messageBag->add('warning', $this->translator->trans('warning.organisation.no_available_roles'));
                $this->logger->warning('No available roles for procedure creation permission for orga with id: ', [
                    'orgaId' => $newOrga->getId(),
                ]);
            }

            // Add new permission in case it is present in the request
            $canCreateProcedures = null;
            if ($permissions->hasPermission('feature_manage_procedure_creation_permission')
                && array_key_exists('canCreateProcedures', $orgaDataArray) && [] !== $availableOrgaRoles) {
                try {
                    if (true === $orgaDataArray['canCreateProcedures']) {
                        $canCreateProcedures = true;
                        $accessControlPermission->createPermissions(AccessControlService::CREATE_PROCEDURES_PERMISSION, $newOrga, $customerHandler->getCurrentCustomer(), $availableOrgaRoles);
                    } else {
                        $canCreateProcedures = false;
                    }
                } catch (NullPointerException) {
                    $this->logger->warning('Role was not found in Customer. Permission is not created', [
                        'roleName'   => RoleInterface::PRIVATE_PLANNING_AGENCY,
                        'permission' => AccessControlService::CREATE_PROCEDURES_PERMISSION,
                    ]);
                }
            }

            // Accepted types get the orga-wide grant by default, unless the admin unticked it while creating the orga
            if (false !== $canCreateProcedures) {
                $userHandler->ensureAccessControl($newOrga, $customerHandler->getCurrentCustomer());
            }

            try {
                $newOrgaCreatedEvent = new NewOrgaCreatedEvent($newOrga, $canCreateProcedures);
                $eventDispatcher->dispatch($newOrgaCreatedEvent);
            } catch (Exception $e) {
                $this->logger->warning('Could not successfully perform orga created event', [$e]);
            }

            $item = $this->resourceService->makeItemOfResource($newOrga, OrgaResourceType::getName());

            return $this->renderResource($item);
        } catch (Exception $e) {
            $this->messageBag->add('error', 'error.organisation.not.created');
            $this->logger->error('Unable to create Orga: ', [$e]);

            return $this->handleApiError($e);
        }
    }

    #[DplanPermissions('feature_orga_edit')]
    #[Route(path: '/api/1.0/organisation/{id}', name: 'organisation_update', options: ['expose' => true], methods: ['PATCH'])]
    public function updateOrga(
        CustomerHandler $customerHandler,
        OrgaHandler $orgaHandler,
        PermissionsInterface $permissions,
        Request $request,
        UserHandler $userHandler,
        AccessControlService $accessControlPermission,
        UserAccessControlService $userAccessControlService,
        EventDispatcherInterface $eventDispatcher,
        string $id): APIResponse
    {
        $orgaId = $id;
        try {
            $requestData = Json::decodeToArray($request->getContent())['data'];

            // validation
            if (!isset($requestData['attributes'])) {
                $requestData['attributes'] = [];
            }
            // check if orga exists
            $preUpdateOrga = $orgaHandler->getOrga($orgaId);
            if (!$preUpdateOrga instanceof Orga) {
                throw OrgaNotFoundException::createFromId($orgaId);
            }
            $orgaDataArray = $requestData;

            $orgaHandler->checkWritabilityOfAttributes($orgaDataArray['attributes']);

            $pendingStatus = OrgaStatusInCustomer::STATUS_PENDING;
            $customersWithPendingInvitableInstitution = $preUpdateOrga->getCustomersByActivationStatus(OrgaTypeInterface::PUBLIC_AGENCY, $pendingStatus);
            $customersWithPendingPlanner = $preUpdateOrga->getCustomersByActivationStatus(OrgaTypeInterface::MUNICIPALITY, $pendingStatus);
            $customersWithPendingPlanningAgency = $preUpdateOrga->getCustomersByActivationStatus(OrgaTypeInterface::PLANNING_AGENCY, $pendingStatus);
            $customersWithPendingHearingAuthority = $preUpdateOrga->getCustomersByActivationStatus(OrgaTypeInterface::HEARING_AUTHORITY_AGENCY, $pendingStatus);
            // Snapshot now: $preUpdateOrga is the same managed entity that updateOrga() mutates below
            $acceptedCustomersBeforeUpdate = $userHandler->getAcceptedCustomerIdsByProcedureCreationType($preUpdateOrga);
            if (is_array($orgaDataArray['attributes']) && array_key_exists('showlist', $orgaDataArray['attributes'])) {
                // explicitly set that show list may be updated
                $userHandler->setCanUpdateShowList(true);
            }

            $updatedOrga = $userHandler->updateOrga($orgaId, $orgaDataArray);

            if ($updatedOrga instanceof Orga) {
                $this->messageBag->add(
                    'confirm',
                    'confirm.orga.updated',
                    ['orgaName' => $updatedOrga->getName()]
                );

                $canManageAllOrgas = $permissions->hasPermission('area_manage_orgas_all');
                $currentCustomer = $canManageAllOrgas ? null : $customerHandler->getCurrentCustomer();

                $userHandler->manageMinimalRoles($updatedOrga, OrgaTypeInterface::PUBLIC_AGENCY, $customersWithPendingInvitableInstitution, $currentCustomer);
                $userHandler->manageMinimalRoles($updatedOrga, OrgaTypeInterface::MUNICIPALITY, $customersWithPendingPlanner, $currentCustomer);
                $userHandler->manageMinimalRoles($updatedOrga, OrgaTypeInterface::PLANNING_AGENCY, $customersWithPendingPlanningAgency, $currentCustomer);
                $userHandler->manageMinimalRoles($updatedOrga, OrgaTypeInterface::HEARING_AUTHORITY_AGENCY, $customersWithPendingHearingAuthority, $currentCustomer);

                $userHandler->manageStatusChangeNotifications($updatedOrga, OrgaTypeInterface::PUBLIC_AGENCY, $customersWithPendingInvitableInstitution, $currentCustomer);
                $userHandler->manageStatusChangeNotifications($updatedOrga, OrgaTypeInterface::MUNICIPALITY, $customersWithPendingPlanner, $currentCustomer);
                $userHandler->manageStatusChangeNotifications($updatedOrga, OrgaTypeInterface::PLANNING_AGENCY, $customersWithPendingPlanningAgency, $currentCustomer);
                $userHandler->manageStatusChangeNotifications($updatedOrga, OrgaTypeInterface::HEARING_AUTHORITY_AGENCY, $customersWithPendingHearingAuthority, $currentCustomer);

                // Runs after updateOrga() so a type accepted in this very request already counts as an available role
                $canCreateProcedures = $this->applyProcedureCreationToggle(
                    $orgaDataArray['attributes'],
                    $updatedOrga,
                    $permissions,
                    $accessControlPermission,
                    $userAccessControlService,
                    $customerHandler->getCurrentCustomer()
                );

                // Grant org-wide procedure creation only for types accepted by this request. Types that were
                // already accepted may have had the grant revoked on purpose, and the form omits unchanged
                // attributes, so their absence in the payload says nothing about the admin's intent.
                // Skip entirely when the admin explicitly disabled it above.
                if (false !== $canCreateProcedures) {
                    $userHandler->ensureAccessControl($updatedOrga, $currentCustomer, $acceptedCustomersBeforeUpdate);
                }

                try {
                    $newOrgaCreatedEvent = new OrgaAdminEditedEvent($updatedOrga, $canCreateProcedures);
                    $eventDispatcher->dispatch($newOrgaCreatedEvent);
                } catch (Exception $e) {
                    $this->logger->warning('Could not successfully perform orga created event', [$e]);
                }

                $item = $this->resourceService->makeItemOfResource($updatedOrga, OrgaResourceType::getName());

                return $this->renderResource($item);
            }

            throw new UnexpectedValueException();
        } catch (Exception $e) {
            return $this->handleApiError($e);
        }
    }
}
