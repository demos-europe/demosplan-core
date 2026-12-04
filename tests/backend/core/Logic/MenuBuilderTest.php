<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Logic;

use DemosEurope\DemosplanAddon\Permission\PermissionEvaluatorInterface;
use DemosEurope\DemosplanAddon\Permission\PermissionInitializerInterface;
use DemosEurope\DemosplanAddon\Permission\ResolvablePermissionCollectionInterface;
use demosplan\DemosPlanCoreBundle\Addon\AddonInfo;
use demosplan\DemosPlanCoreBundle\Addon\AddonRegistry;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\MenuBuilder\MenuBuilder;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\User\CurrentUserService;
use Knp\Menu\MenuFactory;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tests\Base\UnitTestCase;

class MenuBuilderTest extends UnitTestCase
{
    private const ADDON_NAME = 'demos-europe/demosplan-addon-test';

    protected ?MenuBuilder $sut = null;

    public function testAddonEntryIsHiddenIfAddonIsDisabled(): void
    {
        // Arrange
        $this->sut = $this->createSut(false, [$this->createAddonEntry()]);

        // Act
        $menu = $this->sut->createSideMenu();

        // Assert
        self::assertCount(0, $menu->getChildren());
    }

    public function testAddonEntryIsShownIfAddonIsEnabledAndPermissionIsGranted(): void
    {
        // Arrange
        $this->sut = $this->createSut(true, [$this->createAddonEntry()]);

        // Act
        $menu = $this->sut->createSideMenu();

        // Assert
        self::assertCount(1, $menu->getChildren());
        self::assertSame('addon.entry.label', $menu->getChildren()['addon.entry.label']->getName());
    }

    public function testAddonEntryIsHiddenIfAddonIsNotInstalled(): void
    {
        // Arrange
        $entry = $this->createAddonEntry();
        $entry['addon'] = 'demos-europe/not-installed';
        $this->sut = $this->createSut(true, [$entry]);

        // Act
        $menu = $this->sut->createSideMenu();

        // Assert
        self::assertCount(0, $menu->getChildren());
    }

    public function testCoreEntryIsShownRegardlessOfAddonState(): void
    {
        // Arrange
        $entry = $this->createAddonEntry();
        unset($entry['addon']);
        $entry['label'] = 'core.entry.label';
        $this->sut = $this->createSut(false, [$entry]);

        // Act
        $menu = $this->sut->createSideMenu();

        // Assert
        self::assertCount(1, $menu->getChildren());
        self::assertSame('core.entry.label', $menu->getChildren()['core.entry.label']->getName());
    }

    /**
     * @param list<array<string, mixed>> $sideMenuEntries
     */
    private function createSut(bool $addonEnabled, array $sideMenuEntries): MenuBuilder
    {
        $user = $this->createMock(User::class);
        $user->method('isLoggedIn')->willReturn(true);
        $currentUserService = $this->createMock(CurrentUserService::class);
        $currentUserService->method('getUser')->willReturn($user);
        $currentUserService->method('hasAnyPermissions')->willReturn(true);

        $permissionEvaluator = $this->createMock(PermissionEvaluatorInterface::class);
        $permissionEvaluator->method('isPermissionKnown')->willReturn(true);
        $permissionEvaluator->method('isPermissionEnabled')->willReturn(true);

        $currentProcedureService = $this->createMock(CurrentProcedureService::class);
        $currentProcedureService->method('getProcedure')->willReturn(null);

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $requestStack = new RequestStack();
        $requestStack->push(new Request());

        return new MenuBuilder(
            $this->createAddonRegistry($addonEnabled),
            $currentProcedureService,
            $currentUserService,
            new EventDispatcher(),
            new MenuFactory(),
            $permissionEvaluator,
            new ParameterBag(['menu_definitions' => [MenuBuilder::SIDE_MENU => $sideMenuEntries]]),
            $requestStack,
            $translator,
        );
    }

    private function createAddonRegistry(bool $addonEnabled): AddonRegistry
    {
        $permissionInitializer = new class($addonEnabled) implements PermissionInitializerInterface {
            public function __construct(private readonly bool $enabled)
            {
            }

            public function configurePermissions(ResolvablePermissionCollectionInterface $permissionCollection): void
            {
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }
        };

        $registry = new AddonRegistry();
        $registry->boot([new AddonInfo(self::ADDON_NAME, ['enabled' => true], $permissionInitializer)]);

        return $registry;
    }

    /**
     * @return array<string, mixed>
     */
    private function createAddonEntry(): array
    {
        return [
            'label'      => 'addon.entry.label',
            'path'       => 'some_route',
            'addon'      => self::ADDON_NAME,
            'permission' => 'some_addon_permission',
        ];
    }
}
