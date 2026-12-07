<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SeoController extends AbstractController
{
    private const LOCALES = ['fr', 'en', 'ar'];

    #[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function sitemap(UrlGeneratorInterface $urlGenerator): Response
    {
        $urls = [];
        foreach (self::LOCALES as $locale) {
            foreach (['app_home', 'app_booking'] as $route) {
                $urls[] = $urlGenerator->generate($route, ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL);
            }
        }

        return $this->render('seo/sitemap.xml.twig', ['urls' => $urls], new Response('', Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]));
    }

    #[Route('/robots.txt', name: 'app_robots', methods: ['GET'])]
    public function robots(UrlGeneratorInterface $urlGenerator): Response
    {
        $sitemapUrl = $urlGenerator->generate('app_sitemap', [], UrlGeneratorInterface::ABSOLUTE_URL);

        return new Response("User-agent: *\nAllow: /\nSitemap: {$sitemapUrl}\n", Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
