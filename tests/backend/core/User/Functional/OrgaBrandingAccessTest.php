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

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\EventListener\SetHttpTestPermissionsListener;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\FunctionalTestCase;

class OrgaBrandingAccessTest extends FunctionalTestCase
{
    private const BRANDING_URL = '/organisation/branding/edit/%s';

    private ?KernelBrowser $client = null;

    private ?User $user = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = $this->makeClient();
        $this->client->setServerParameter(
            SetHttpTestPermissionsListener::X_DPLAN_TEST_PERMISSIONS,
            'area_manage_orgadata,feature_orga_logo_edit'
        );
        $this->user = $this->getUserReference(LoadUserData::TEST_USER_PLANNER_AND_PUBLIC_INTEREST_BODY);
        $this->client->loginUser($this->user, 'main');
    }

    public function testBrandingOfOwnOrganisationIsShown(): void
    {
        $this->client->request('GET', sprintf(self::BRANDING_URL, $this->user->getOrganisationId()));

        self::assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
    }

    public function testBrandingOfOtherOrganisationIsDenied(): void
    {
        // Arrange
        $otherOrga = OrgaFactory::createOne(['name' => 'Unchanged name']);

        // Act
        $this->client->request('POST', sprintf(self::BRANDING_URL, $otherOrga->getId()), [
            'r_logoDelete' => 'deleteLogo',
        ]);

        // Assert
        $response = $this->client->getResponse();
        self::assertTrue($response->isRedirect());
        self::assertStringNotContainsString('/organisation/branding/edit/', (string) $response->headers->get('Location'));
    }
}
