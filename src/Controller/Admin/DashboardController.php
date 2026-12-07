<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\RequestStack;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly ?RequestStack $requestStack = null) {}

    #[Route('/{_locale}/admin', name: 'app_admin_locale', requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function locale(Request $request): Response
    {
        $request->getSession()->set('_locale', $request->getLocale());
        $request->getSession()->set('_admin_locale', $request->getLocale());
        return $this->redirectToRoute('admin');
    }

    public function index(): Response
    {
        /** @var AdminUrlGenerator $adminUrlGenerator */
        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);

        return $this->redirect(
            $adminUrlGenerator
                ->setController(BookingCrudController::class)
                ->generateUrl()
        );
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Fleur de Lys Beauty & Spa');
    }

    public function configureMenuItems(): iterable
    {
        $request = $this->requestStack?->getCurrentRequest();
        $locale = $request?->getSession()->get('_admin_locale', $request->getLocale()) ?? 'fr';
        $labels = match ($locale) {
            'ar' => ['dashboard'=>'لوحة التحكم','site'=>'الموقع','spaces'=>'الفضاءات','categories'=>'الفئات','services'=>'العلاجات','realisations'=>'إنجازاتنا','activity'=>'النشاط','bookings'=>'الحجوزات','rewards'=>'المكافآت','users'=>'المستخدمون','language'=>'اللغة','schedule'=>'الجدول','promotions'=>'العروض','settings'=>'الإعدادات','loyalty'=>'الولاء','audit'=>'سجل التدقيق'],
            'en' => ['dashboard'=>'Dashboard','site'=>'Website','spaces'=>'Locations','categories'=>'Categories','services'=>'Treatments','realisations'=>'Our work','activity'=>'Activity','bookings'=>'Appointments','rewards'=>'Rewards','users'=>'Users','language'=>'Language','schedule'=>'Schedule','promotions'=>'Promotions','settings'=>'Settings','loyalty'=>'Loyalty ledger','audit'=>'Audit log'],
            default => ['dashboard'=>'Tableau de bord','site'=>'Site','spaces'=>'Établissements','categories'=>'Catégories','services'=>'Prestations','realisations'=>'Réalisations','activity'=>'Activité','bookings'=>'Réservations','rewards'=>'Récompenses','users'=>'Utilisateurs','language'=>'Langue','schedule'=>'Horaires','promotions'=>'Promotions','settings'=>'Paramètres','loyalty'=>'Historique fidélité','audit'=>'Journal d’audit'],
        };
        yield MenuItem::linkToDashboard($labels['dashboard'], 'fa fa-house');
        yield MenuItem::section($labels['site']);
        yield MenuItem::linkTo(EtablissementCrudController::class, $labels['spaces'], 'fa fa-location-dot');
        yield MenuItem::linkTo(OpeningHoursCrudController::class, $labels['schedule'], 'fa fa-clock');
        yield MenuItem::linkTo(ClosureCrudController::class, $labels['schedule'].' — Fermetures', 'fa fa-calendar-xmark');
        yield MenuItem::linkTo(ServiceCategoryCrudController::class, $labels['categories'], 'fa fa-tags');
        yield MenuItem::linkTo(ServiceCrudController::class, $labels['services'], 'fa fa-spa');
        yield MenuItem::linkTo(RealisationCrudController::class, $labels['realisations'], 'fa fa-camera');
        yield MenuItem::section($labels['activity']);
        yield MenuItem::linkTo(BookingCrudController::class, $labels['bookings'], 'fa fa-calendar');
        yield MenuItem::linkTo(RewardCrudController::class, $labels['rewards'], 'fa fa-gift');
        yield MenuItem::linkTo(GiftCardCrudController::class, 'Cartes cadeaux', 'fa fa-ticket');
        yield MenuItem::linkTo(LoyaltyTransactionCrudController::class, $labels['loyalty'], 'fa fa-coins');
        yield MenuItem::linkTo(OfferCrudController::class, $labels['promotions'], 'fa fa-percent');
        yield MenuItem::linkTo(PromoCodeCrudController::class, 'Codes promotionnels', 'fa fa-tag');
        yield MenuItem::linkTo(SettingCrudController::class, $labels['settings'], 'fa fa-sliders');
        yield MenuItem::linkTo(UserCrudController::class, $labels['users'], 'fa fa-users');
        yield MenuItem::linkTo(AuditLogCrudController::class, $labels['audit'], 'fa fa-clipboard-list');
        yield MenuItem::section($labels['language']);
        yield MenuItem::linkToUrl('Français', 'fa fa-language', '/fr/admin');
        yield MenuItem::linkToUrl('English', 'fa fa-language', '/en/admin');
        yield MenuItem::linkToUrl('العربية', 'fa fa-language', '/ar/admin');
    }
}
