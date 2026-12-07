<?php

namespace App\Controller;

use App\Repository\EtablissementRepository;
use App\Repository\RealisationRepository;
use App\Repository\ServiceCategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/{_locale}', name: 'app_home', requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function index(
        Request $request,
        EtablissementRepository $etablissements,
        ServiceCategoryRepository $categories,
        RealisationRepository $realisations,
    ): Response {
        $locale = $request->getLocale();

        return $this->render('home/index.html.twig', [
            'etablissements' => $etablissements->findBy(['active' => true], ['sortOrder' => 'ASC']),
            'categories' => $categories->findBy(['active' => true], ['sortOrder' => 'ASC']),
            'realisations' => $realisations->findBy(['published' => true], ['sortOrder' => 'ASC']),
            'locale' => $locale,
        ]);
    }
}
