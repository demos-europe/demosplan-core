<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Base;

use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\EventListener\SetHttpTestPermissionsListener;
use Lexik\Bundle\JWTAuthenticationBundle\Security\Authenticator\Token\JWTPostAuthenticationToken;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;

abstract class AbstractApiTest extends FunctionalTestCase
{
    /**
     * @var KernelBrowser
     */
    protected $client;

    /**
     * @var RouterInterface
     */
    protected $router;

    /**
     * @var JWTTokenManagerInterface
     */
    protected $tokenManager;

    protected function setUp(): void
    {
        parent::setUp();
        static::ensureKernelShutdown();
        // the createClient() method cannot be used when kernel is booted
        $this->client = static::createClient();
        $serverParameters = $this->getServerParameters();
        $this->client->setServerParameters($serverParameters);

        $this->router = $this->getContainer()->get(RouterInterface::class);
        $this->tokenManager = $this->getContainer()->get(JWTTokenManagerInterface::class);
    }

    /**
     * @return string the JWT token to authenticate in API requests as the given user
     */
    /**
     * Creates a persisted user that is able to authenticate and is not redirected to the welcome page.
     *
     * @param array<string, mixed> $attributes overrides for the factory defaults
     */
    protected function createApiUser(array $attributes = []): User
    {
        return UserFactory::new(array_merge([
            'login' => 'api-test-user-'.uniqid('', true).'@example.com',
        ], $attributes))
            ->afterInstantiate(static function (User $user): void {
                $user->setProfileCompleted(true);
            })
            ->create()
            ->_real();
    }

    protected function initializeUser(User $user): string
    {
        $token = $this->tokenManager->create($user);
        $userToken = new JWTPostAuthenticationToken($user, 'api', $user->getDplanRolesArray(), $token);
        $this->tokenStorage->setToken($userToken);

        return $token;
    }

    protected function sendRequest(string $urlPath, string $method, User $user, ?Procedure $procedure, array $requestBody = []): Response
    {
        $jwtToken = $this->initializeUser($user);
        $headers = $this->getAdditionalHeaders($jwtToken, $procedure);
        $content = [] === $requestBody
            ? null
            : Json::encode($requestBody);

        $this->client->request($method, $urlPath, [], [], $headers, $content);

        return $this->client->getResponse();
    }

    /**
     * @return array<string, string>
     */
    protected function getAdditionalHeaders(string $jwtToken, ?Procedure $procedure): array
    {
        $headers = [
            'HTTP_X-JWT-Authorization' => "Bearer $jwtToken",
        ];
        if (null !== $procedure) {
            $headers['HTTP_X_DEMOSPLAN_PROCEDURE_ID'] = $procedure->getId();
        }

        return $headers;
    }

    /**
     * Override method to enable permissions via HTTP server param that
     * evaluated in {@see SetHttpTestPermissionsListener}.
     */
    protected function enablePermissions(array $permissionsToEnable): void
    {
        $this->client->setServerParameter(SetHttpTestPermissionsListener::X_DPLAN_TEST_PERMISSIONS, implode(',', $permissionsToEnable));
    }

    abstract protected function getServerParameters(): array;
}
