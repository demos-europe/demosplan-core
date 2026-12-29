<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Controller\User;

use DemosEurope\DemosplanAddon\Contracts\ApiRequest\JsonApiEsServiceInterface;
use DemosEurope\DemosplanAddon\Controller\APIController;
use DemosEurope\DemosplanAddon\Response\APIResponse;
use demosplan\DemosPlanCoreBundle\Attribute\DplanPermissions;
use demosplan\DemosPlanCoreBundle\Exception\MessageBagException;
use demosplan\DemosPlanCoreBundle\Logic\ApiRequest\SearchParams;
use demosplan\DemosPlanCoreBundle\Logic\JsonApiActionService;
use demosplan\DemosPlanCoreBundle\Logic\JsonApiPaginationParser;
use demosplan\DemosPlanCoreBundle\ResourceTypes\AdministratableUserResourceType;
use demosplan\DemosPlanCoreBundle\Utilities\DemosPlanPaginator;
use EDT\DqlQuerying\SortMethodFactories\SortMethodFactory;
use EDT\JsonApi\RequestHandling\PaginatorFactory;
use EDT\JsonApi\RequestHandling\UrlParameter;
use EDT\Querying\ConditionParsers\Drupal\DrupalFilterParser;
use Exception;
use League\Fractal\Resource\Collection;
use Pagerfanta\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class DemosPlanUserAPIController extends APIController
{
    /**
     * @throws MessageBagException
     */
    #[DplanPermissions('feature_user_list')]
    #[Route(path: '/api/1.0/user', name: 'dplan_api_users_get', options: ['expose' => true], methods: ['GET'])]
    public function list(
        AdministratableUserResourceType $userType,
        DrupalFilterParser $filterParser,
        JsonApiActionService $jsonApiActionService,
        JsonApiPaginationParser $paginationParser,
        PaginatorFactory $paginatorFactory,
        Request $request,
        SortMethodFactory $sortMethodFactory,
    ): APIResponse {
        try {
            if ($request->query->has(UrlParameter::FILTER)) {
                $filterArray = $request->query->all(UrlParameter::FILTER);
                $filterArray = $filterParser->validateFilter($filterArray);
                $conditions = $filterParser->parseFilter($filterArray);
            } else {
                $conditions = [];
            }

            $sortMethods = [
                $sortMethodFactory->propertyAscending($userType->lastname),
                $sortMethodFactory->propertyAscending($userType->firstname),
            ];

            $searchParams = SearchParams::createOptional($request->query->all(JsonApiEsServiceInterface::SEARCH));
            if (!$searchParams instanceof SearchParams) {
                $listResult = $jsonApiActionService->listObjects($userType, $conditions, $sortMethods);
            } else {
                $listResult = $jsonApiActionService->searchObjects($userType, $searchParams, $conditions, $sortMethods);
            }
            $users = $listResult->getList();

            $adapter = new ArrayAdapter($users);
            $paginator = new DemosPlanPaginator($adapter);
            $pagination = $paginationParser->parseApiPaginationProfile(
                $this->request->query->all(UrlParameter::PAGE),
                $this->request->query->get(UrlParameter::SORT, ''),
                25
            );
            $paginator->setCurrentPage($pagination->getNumber());
            $paginatorAdapter = $paginatorFactory->createPaginatorAdapter($paginator, $request);

            $transformer = $userType->getTransformer();
            $collection = new Collection($paginator, $transformer, 'User');
            $collection->setPaginator($paginatorAdapter);

            return $this->renderResource($collection);
        } catch (Exception $e) {
            $this->messageBag->add('error', 'warning.access.denied');
            $this->logger->error('Unable to get user list: '.$e);

            return $this->handleApiError($e);
        }
    }
}
