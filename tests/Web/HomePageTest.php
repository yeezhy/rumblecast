<?php

declare(strict_types=1);

namespace App\Tests\Web;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomePageTest extends WebTestCase
{
    public function testHomePageIsDisplayedInEnglishWithHtmx(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Rumblecast');
        self::assertSelectorTextContains('main', 'Find the bass tone of a song and get a REAPER FX chain to recreate it.');
        self::assertSame('en', $crawler->filter('html')->attr('lang'));
        self::assertCount(1, $crawler->filter('script[src*="htmx"]'));
    }
}