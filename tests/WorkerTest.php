<?php

declare(strict_types=1);

namespace uiawesome\theme\tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use uiawesome\html\helper\Attributes;
use uiawesome\theme\{Recipe, Theme};
use uiawesome\theme\tests\support\{Box, Part};

use function memory_get_usage;

/**
 * Unit tests for {@see Theme} instances shared by the requests of a long-running worker.
 */
#[Group('theme')]
final class WorkerTest extends TestCase
{
    public function testSharedThemeKeepsStateAndMemoryAcrossRequests(): void
    {
        $theme = Theme::of(
            Part::class,
            static fn(Part $part): Recipe|string => match ($part) {
                Part::MENU => new Recipe(
                    Box::class,
                    'menu',
                    static fn(Box $box): Box => $box->icon('caret'),
                ),
                Part::TABLE => 'table',
                Part::TABLE_STRIPED => 'striped',
            },
        );

        $request = static function (int $id) use ($theme): string {
            $attributes = $theme->attributes(
                [
                    Part::TABLE,
                    Part::TABLE_STRIPED,
                ],
                [
                    'class' => "r{$id}",
                    'id' => $id,
                ],
            );

            $menu = $theme->with(
                Part::TABLE,
                "table-{$id}",
            )->apply(new Box(), Part::TABLE, Part::MENU);

            return '<table' . Attributes::render($attributes) . '>' . $menu;
        };

        $first = $request(1);

        $memory = memory_get_usage();

        for ($id = 2; $id <= 5000; $id++) {
            $request($id);
        }

        self::assertSame(
            $memory,
            memory_get_usage(),
            'Requests must not leave anything in memory.',
        );
        self::assertSame(
            '<table class="table striped r1" id="1"><div class="table-1 menu"><i class="caret"></i></div>',
            $first,
            'Markup must have the values of the request.',
        );
        self::assertSame(
            $first,
            $request(1),
            'Earlier requests must not change the answers.',
        );
    }
}
