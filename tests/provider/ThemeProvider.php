<?php

declare(strict_types=1);

namespace uiawesome\theme\tests\provider;

use Closure;
use Stringable;
use uiawesome\theme\tests\support\{Box, OtherPart, Part, Text};
use uiawesome\theme\Theme;
use UnitEnum;

/**
 * Data provider for {@see \uiawesome\theme\tests\ThemeTest} test cases.
 */
final class ThemeProvider
{
    /**
     * Attributes of an answer, with the ones that {@see \uiawesome\theme\Theme::attributes()} returns.
     *
     * @return array<string, array{mixed[], mixed[]}>
     */
    public static function answers(): array
    {
        return [
            'array of prefixed attributes' => [
                [
                    'aria' => [
                        'busy' => false,
                        'hidden' => true,
                    ],
                    'data' => ['menu' => 'main'],
                ],
                [
                    'aria-busy' => 'false',
                    'aria-hidden' => 'true',
                    'data-menu' => 'main',
                ],
            ],
            'boolean attribute' => [
                ['hidden' => true],
                ['hidden' => true],
            ],
            'boolean value of a prefixed attribute' => [
                [
                    'aria-busy' => true,
                    'data-menu' => true,
                    'data-open' => false,
                ],
                [
                    'aria-busy' => 'true',
                    'data-menu' => true,
                    'data-open' => false,
                ],
            ],
            'closure' => [
                ['title' => static fn(): string => 'Users'],
                ['title' => 'Users'],
            ],
            'empty array' => [
                [],
                [],
            ],
            'name in camel case' => [
                ['viewBox' => '0 0 16 16'],
                ['viewBox' => '0 0 16 16'],
            ],
            'names that only contain rejected ones' => [
                [
                    '_on' => 'a',
                    'data-on' => 'b',
                    'data-style' => 'c',
                    'stylesheet' => 'd',
                ],
                [
                    '_on' => 'a',
                    'data-on' => 'b',
                    'data-style' => 'c',
                    'stylesheet' => 'd',
                ],
            ],
            'null' => [
                [
                    'role' => 'grid',
                    'title' => null,
                ],
                ['role' => 'grid'],
            ],
            'scalar value of a prefix' => [
                ['data' => 'users.svg'],
                ['data' => 'users.svg'],
            ],
        ];
    }
    /**
     * Attribute names that a theme cannot answer with.
     *
     * @return array<string, array{int|string}>
     */
    public static function attributesNotAllowed(): array
    {
        return [
            'empty name' => [''],
            'event handler' => ['onclick'],
            'event handler in upper case' => ['ONCLICK'],
            'event handler of an unknown event' => ['onx'],
            'group of event handlers' => ['on'],
            'name ending with a line feed' => ["title\n"],
            'name followed by an event handler' => ['title onclick'],
            'name starting with a dash' => ['-title'],
            'numeric key' => [0],
            'style' => ['style'],
            'style in upper case' => ['STYLE'],
        ];
    }

    /**
     * Attributes of a caller, with the ones expected for a part whose answer sets `aria-busy`, `data-menu` and `title`.
     *
     * @return array<string, array{mixed[], mixed[], string}>
     */
    public static function callerAttributes(): array
    {
        return [
            'array of prefixed attributes' => [
                [
                    'aria' => ['busy' => 'false'],
                    'data' => [
                        'menu' => 'caller',
                        'page' => 2,
                    ],
                ],
                [
                    'aria-busy' => 'false',
                    'data-menu' => 'caller',
                    'title' => 'theme',
                    'data-page' => 2,
                ],
                ' title="theme" aria-busy="false" data-menu="caller" data-page="2"',
            ],
            'array that removes a prefixed attribute' => [
                ['data' => ['menu' => null]],
                [
                    'aria-busy' => 'true',
                    'title' => 'theme',
                ],
                ' title="theme" aria-busy="true"',
            ],
            'none' => [
                [],
                [
                    'aria-busy' => 'true',
                    'data-menu' => 'theme',
                    'title' => 'theme',
                ],
                ' title="theme" aria-busy="true" data-menu="theme"',
            ],
            'null' => [
                ['title' => null],
                [
                    'aria-busy' => 'true',
                    'data-menu' => 'theme',
                    'title' => null,
                ],
                ' aria-busy="true" data-menu="theme"',
            ],
            'other attribute' => [
                ['id' => 'users'],
                [
                    'aria-busy' => 'true',
                    'data-menu' => 'theme',
                    'title' => 'theme',
                    'id' => 'users',
                ],
                ' id="users" title="theme" aria-busy="true" data-menu="theme"',
            ],
            'same attribute' => [
                [
                    'data-menu' => 'caller',
                    'title' => 'caller',
                ],
                [
                    'aria-busy' => 'true',
                    'data-menu' => 'caller',
                    'title' => 'caller',
                ],
                ' title="caller" aria-busy="true" data-menu="caller"',
            ],
            'scalar value of a prefix' => [
                ['data' => 'users.svg'],
                [
                    'aria-busy' => 'true',
                    'data-menu' => 'theme',
                    'title' => 'theme',
                    'data' => 'users.svg',
                ],
                ' title="theme" data="users.svg" aria-busy="true" data-menu="theme"',
            ],
        ];
    }

    /**
     * Class values of a caller, with the attributes expected when the theme answers with the class `theme`.
     *
     * @return array<string, array{array<string>|string|Stringable|UnitEnum|null, array{class?: string|null}}>
     */
    public static function callerClasses(): array
    {
        return [
            'array' => [
                ['first', 'second'],
                ['class' => 'theme first second'],
            ],
            'duplicate' => [
                'theme own',
                ['class' => 'theme own'],
            ],
            'empty string' => [
                '',
                ['class' => 'theme'],
            ],
            'enum' => [
                OtherPart::TABLE,
                ['class' => 'theme other-table'],
            ],
            'null' => [
                null,
                ['class' => null],
            ],
            'string' => [
                'own',
                ['class' => 'theme own'],
            ],
            'stringable' => [
                new Text('own'),
                ['class' => 'theme own'],
            ],
        ];
    }

    /**
     * Recipes that set an attribute that a theme cannot set, with the name of the attribute.
     *
     * @return array<string, array{Closure(Box): Box, string}>
     */
    public static function recipesNotAllowed(): array
    {
        return [
            'event handler' => [
                static fn(Box $box): Box => $box->attributes(['title' => 'Users', 'onclick' => 'open()']),
                'onclick',
            ],
            'style' => [
                static fn(Box $box): Box => $box->attributes(['style' => 'color: red']),
                'style',
            ],
            'style that the caller also sets' => [
                static fn(Box $box): Box => $box
                    ->attributes(['style' => 'width: 10%'])
                    ->attributes(['style' => 'width: 20%']),
                'style',
            ],
        ];
    }

    /**
     * Ways to replace the answer for {@see Part::MENU} with the class `application`.
     *
     * @return array<string, array{Closure(Theme): Theme}>
     */
    public static function replacements(): array
    {
        return [
            'compose' => [
                static fn(Theme $theme): Theme => Theme::compose(
                    $theme,
                    Theme::compose()->with(Part::MENU, 'application'),
                ),
            ],
            'with' => [
                static fn(Theme $theme): Theme => $theme->with(Part::MENU, 'application'),
            ],
        ];
    }
}
