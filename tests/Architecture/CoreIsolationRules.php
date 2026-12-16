<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

/**
 * Architecture rules checked by PHPStan (PHPat), see docs/adr/0004-symfony-php.md.
 */
final class CoreIsolationRules
{
    public function testCoreDependsOnNeitherFrameworkNorPersistenceNorHttp(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Core'))
            ->shouldNotDependOn()
            ->classes(
                Selector::inNamespace('Symfony'),
                Selector::inNamespace('Doctrine'),
                Selector::inNamespace('Twig'),
                Selector::inNamespace('Psr\Http'),
                Selector::inNamespace('GuzzleHttp'),
                Selector::inNamespace('Http'),
                Selector::AllOf(
                    Selector::inNamespace('App'),
                    Selector::Not(Selector::inNamespace('App\Core')),
                ),
            )
            ->because('the core is pure PHP: frameworks, persistence, HTTP and adapters stay outside of it (ADR 0004)');
    }
}