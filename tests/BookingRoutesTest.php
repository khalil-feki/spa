<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;

final class BookingRoutesTest extends KernelTestCase
{
    public function testPostRequestsReachTheBookingSubmitRoute(): void
    {
        self::bootKernel();

        $router = self::getContainer()->get(RouterInterface::class);
        $context = new RequestContext();
        $context->setMethod('POST');
        $matcher = new UrlMatcher($router->getRouteCollection(), $context);

        $matchedRoute = $matcher->match('/en/reserver');

        self::assertSame('app_booking_submit', $matchedRoute['_route']);
    }
}
