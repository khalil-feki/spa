<?php

namespace App\Tests;

use App\Controller\Admin\BookingCrudController;
use App\Controller\Admin\AuditLogCrudController;
use App\Controller\Admin\ClosureCrudController;
use App\Controller\Admin\DashboardController;
use App\Controller\Admin\EtablissementCrudController;
use App\Controller\Admin\GiftCardCrudController;
use App\Controller\Admin\LoyaltyTransactionCrudController;
use App\Controller\Admin\OfferCrudController;
use App\Controller\Admin\OpeningHoursCrudController;
use App\Controller\Admin\PromoCodeCrudController;
use App\Controller\Admin\RealisationCrudController;
use App\Controller\Admin\RewardCrudController;
use App\Controller\Admin\SettingCrudController;
use App\Controller\Admin\ServiceCategoryCrudController;
use App\Controller\Admin\ServiceCrudController;
use App\Controller\Admin\UserCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Menu\MenuItemInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Menu\DashboardMenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Menu\ControllerMenuItem;
use PHPUnit\Framework\TestCase;

final class AdminDashboardMenuTest extends TestCase
{
    public function testDashboardMenuUsesSupportedCrudLinks(): void
    {
        $items = iterator_to_array((new DashboardController())->configureMenuItems());

        self::assertInstanceOf(DashboardMenuItem::class, $items[0]);

        $crudMenuItems = array_values(array_filter(
            $items,
            static fn (MenuItemInterface $item): bool => $item instanceof ControllerMenuItem,
        ));

        self::assertCount(15, $crudMenuItems);

        foreach ([
            EtablissementCrudController::class,
            OpeningHoursCrudController::class,
            ClosureCrudController::class,
            ServiceCategoryCrudController::class,
            ServiceCrudController::class,
            RealisationCrudController::class,
            BookingCrudController::class,
            RewardCrudController::class,
            GiftCardCrudController::class,
            LoyaltyTransactionCrudController::class,
            OfferCrudController::class,
            PromoCodeCrudController::class,
            SettingCrudController::class,
            UserCrudController::class,
            AuditLogCrudController::class,
        ] as $controller) {
            self::assertContains($controller, array_map(
                static fn (ControllerMenuItem $item): ?string => $item->getAsDto()->getRouteParameters()['crudControllerFqcn'] ?? null,
                $crudMenuItems,
            ));
        }
    }
}
