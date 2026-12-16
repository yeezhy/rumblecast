<?php

declare(strict_types=1);

namespace App\Tests\Web;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SongPageTest extends WebTestCase
{
    public function testTheSongPageShowsTheRecipeAndOffersTheScript(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/songs/kiss-detroit-rock-city');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Detroit Rock City');
        self::assertSelectorTextContains('h1', 'Kiss');
        self::assertSame(
            ["Blue Cat's Free Amp", 'ReaEQ', 'ReaEQ'],
            $crawler->filter('[data-recipe-step] [data-plugin]')->each(static fn ($node): string => $node->text()),
        );
        self::assertSelectorTextContains('[data-recipe-step]:first-child', 'Ampeg SVT');
        self::assertSelectorTextContains('[data-recipe-step]:first-child', 'Model');
        self::assertSelectorTextContains('[data-recipe-step]:first-child', 'Classic Bass');
        self::assertSelectorExists('[data-provisional-warning]');

        $client->click($crawler->selectLink('Download the REAPER script')->link());

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=rumblecast-kiss-detroit-rock-city.lua');
        self::assertStringContainsString('set_param(track, fx, "2:2", 1)', (string) $client->getInternalResponse()->getContent());
    }

    public function testAnUnknownSongIsNotFound(): void
    {
        $client = static::createClient();

        $client->request('GET', '/songs/nobody-no-song');

        self::assertResponseStatusCodeSame(404);
    }
}
