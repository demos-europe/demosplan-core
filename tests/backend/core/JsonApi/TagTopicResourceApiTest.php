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

use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\TagFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\TagTopicFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;

class TagTopicResourceApiTest extends AbstractApiTest
{
    /**
     * /api/3.0/* routes use the session-based `main` firewall, see {@see TagResourceApiTest}.
     */
    private function loginUserForApiPlatform(User $user): void
    {
        $this->client->loginUser($user, 'main');
    }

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
        return [
            'HTTP_ACCEPT' => 'application/vnd.api+json',
        ];
    }

    public function testGetCollectionIncludesTagsOfTopic(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $topic = TagTopicFactory::createOne(['procedure' => $procedure, 'title' => 'Umwelt']);
        $tagB = TagFactory::createOne(['topic' => $topic, 'title' => 'Laerm', 'sortIndex' => 20]);
        $tagA = TagFactory::createOne(['topic' => $topic, 'title' => 'Abwasser', 'sortIndex' => 10]);
        $user = $this->createApiUser();
        // Force the request to load the topic from the database, otherwise it reuses the one held in
        // memory with its tags in creation order. The client has its own kernel and entity manager.
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $this->enablePermissions(['area_statement_segmentation']);
        $this->loginUserForApiPlatform($user);

        $query = http_build_query([
            'fields'  => [
                'TagTopic' => 'title,tags',
                'tags'     => 'sortIndex,title',
            ],
            'include' => 'tags',
            'sort'    => 'title',
        ]);

        $response = $this->sendRequest('/api/3.0/TagTopic?'.$query, 'GET', $user, $procedure);

        $content = $response->getContent();
        self::assertIsString($content);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $decoded = Json::decodeToArray($content);

        self::assertSame(
            [$tagA->getId(), $tagB->getId()],
            array_column($decoded['data'][0]['relationships']['tags']['data'], 'id')
        );
        self::assertEqualsCanonicalizing(
            [$tagA->getId(), $tagB->getId()],
            array_column($decoded['included'] ?? [], 'id')
        );
    }

    public function testGetCollectionOmitsTopicsOfOtherProcedures(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $otherProcedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $topic = TagTopicFactory::createOne(['procedure' => $procedure]);
        TagTopicFactory::createOne(['procedure' => $otherProcedure]);
        $user = $this->createApiUser();
        $this->enablePermissions(['area_statement_segmentation']);
        $this->loginUserForApiPlatform($user);

        $response = $this->sendRequest('/api/3.0/TagTopic', 'GET', $user, $procedure);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $content = $response->getContent();
        self::assertIsString($content);
        self::assertSame([$topic->getId()], array_column(Json::decodeToArray($content)['data'], 'id'));
    }
}
