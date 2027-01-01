<?php

declare(strict_types=1);

namespace uiawesome\theme\tests;

use Closure;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use Stringable;
use uiawesome\html\helper\Attributes;
use uiawesome\theme\exception\Message;
use uiawesome\theme\{Recipe, Theme};
use uiawesome\theme\tests\provider\ThemeProvider;
use uiawesome\theme\tests\support\{Box, OtherPart, Part};
use UnhandledMatchError;
use UnitEnum;

/**
 * Unit tests for the {@see Theme} class.
 *
 * {@see ThemeProvider} for test case data providers.
 */
#[Group('theme')]
final class ThemeTest extends TestCase
{
    public function testApplyAddsAttributesToComponent(): void
    {
        $theme = Theme::compose()->with(
            Part::TABLE,
            [
                'aria-busy' => true,
                'class' => 'table',
                'id' => 'theme-id',
            ],
        );

        $box = new Box()->attributes(
            [
                'class' => 'own',
                'id' => 'own-id',
                'title' => 'Users',
            ],
        );

        self::assertSame(
            '<div class="own table" id="theme-id" title="Users" aria-busy="true"></div>',
            (string) $theme->apply($box, Part::TABLE),
            'Classes must join and other attributes must be replaced.',
        );
        self::assertSame(
            '<div class="own" id="own-id" title="Users"></div>',
            (string) $box,
            'Original component must not change.',
        );
    }

    public function testApplyKeepsStyleOfCaller(): void
    {
        $theme = Theme::compose()->with(
            Part::MENU,
            new Recipe(
                Box::class,
                'menu',
                static fn(Box $box): Box => $box->icon('caret'),
            ),
        );

        self::assertSame(
            "<div class=\"menu\" style='width: 10%'><i class=\"caret\"></i></div>",
            (string) $theme->apply(new Box()->attributes(['style' => 'width: 10%']), Part::MENU),
            'Only the attributes that the recipe changes must be checked.',
        );
    }

    public function testApplyReturnsSameComponentWithoutAnswer(): void
    {
        $box = new Box();

        $theme = Theme::compose()->with(
            Part::TABLE,
            '',
        );

        self::assertSame(
            $box,
            $theme->apply($box, Part::TABLE_STRIPED, OtherPart::TABLE),
            'Part without an answer must keep the instance.',
        );
        self::assertSame(
            $box,
            $theme->apply($box, Part::TABLE),
            'Empty answer must keep the instance.',
        );
        self::assertSame(
            $box,
            $theme->apply($box),
            'Component without parts must keep the instance.',
        );
    }

    public function testApplyRunsRecipeAfterAttributesWithThemeInUse(): void
    {
        $seen = [];

        $menu = new Recipe(
            Box::class,
            'menu',
            static function (Box $box, Theme $theme) use (&$seen): Box {
                $seen = $box->getAttributes();

                return $box->icon((string) $theme->apply(new Box(), Part::TABLE_STRIPED));
            },
        );

        $theme = Theme::of(
            Part::class,
            static fn(Part $part): Recipe|string => match ($part) {
                Part::MENU => $menu,
                Part::TABLE => 'table',
                Part::TABLE_STRIPED => 'pack',
            },
        )->with(
            Part::TABLE_STRIPED,
            'application',
        );

        self::assertSame(
            '<div class="table menu"><i class="<div class="application"></div>"></i></div>',
            (string) $theme->apply(new Box(), Part::TABLE, Part::MENU),
            'Recipe must receive the theme that is applied, with its replaced answers.',
        );
        self::assertSame(
            ['class' => 'table menu'],
            $seen,
            'Recipe must see the attributes of the earlier parts and of its own.',
        );
    }

    public function testApplySkipsPartWithoutAnswerBetweenOthers(): void
    {
        $theme = Theme::compose()
            ->with(Part::TABLE, 'first')
            ->with(Part::MENU, 'last');

        self::assertSame(
            '<div class="first last"></div>',
            (string) $theme->apply(new Box(), Part::TABLE, Part::TABLE_STRIPED, Part::MENU),
            'Parts after one without an answer must apply.',
        );
    }

    public function testAttributesAnswersForPartWithRecipe(): void
    {
        $theme = Theme::compose()->with(
            Part::MENU,
            new Recipe(
                Box::class,
                [
                    'class' => 'menu',
                    'role' => 'menu',
                ],
                static fn(Box $box): Box => $box->icon('x'),
            ),
        );

        self::assertSame(
            [
                'class' => 'menu',
                'role' => 'menu',
                'id' => 'own',
            ],
            $theme->attributes(Part::MENU, ['id' => 'own']),
            'Template must get the attributes that the recipe states.',
        );
    }

    /**
     * @param mixed[] $answer
     * @param mixed[] $expected
     */
    #[DataProviderExternal(ThemeProvider::class, 'answers')]
    public function testAttributesAnswersWithNormalizedAttributes(array $answer, array $expected): void
    {
        self::assertSame(
            $expected,
            Theme::compose()
                ->with(Part::TABLE, $answer)
                ->attributes(Part::TABLE),
            'Answer must hold plain attribute names and values.',
        );
    }

    public function testAttributesKeepsPartsOfOtherEnumsApart(): void
    {
        $theme = Theme::compose(
            Theme::of(
                Part::class,
                static fn(Part $part): string => "part-{$part->name}",
            ),
            Theme::of(
                OtherPart::class,
                static fn(OtherPart $part): string => $part->value,
            ),
        );

        self::assertSame(
            ['class' => 'part-TABLE'],
            $theme->attributes(Part::TABLE),
            'First enum must keep its answer.',
        );
        self::assertSame(
            ['class' => 'other-table'],
            $theme->attributes(OtherPart::TABLE),
            'Case of the same name must have its own answer.',
        );
    }

    public function testAttributesKeepsTheLastValueOfCallerOverItsOwnNull(): void
    {
        $theme = Theme::compose()->with(
            Part::TABLE,
            ['data-menu' => 'theme'],
        );

        self::assertSame(
            ['data-menu' => 'caller'],
            $theme->attributes(
                Part::TABLE,
                [
                    'data-menu' => null,
                    'data' => ['menu' => 'caller'],
                ],
            ),
            "A value written after a 'null' under another form of the name must win.",
        );
        self::assertSame(
            ['data-menu' => null],
            $theme->attributes(
                Part::TABLE,
                [
                    'data' => ['menu' => 'caller'],
                    'data-menu' => null,
                ],
            ),
            "A 'null' written last must remove the attribute and stay in the result.",
        );
    }

    /**
     * @param array<string>|string|Stringable|UnitEnum|null $class
     * @param array{class?: string|null} $expected
     */
    #[DataProviderExternal(ThemeProvider::class, 'callerClasses')]
    public function testAttributesMergesClassOfCaller(
        array|string|Stringable|UnitEnum|null $class,
        array $expected,
    ): void {
        self::assertSame(
            $expected,
            Theme::compose()
                ->with(Part::TABLE, 'theme')
                ->attributes(Part::TABLE, ['class' => $class]),
            'Theme classes must come first, without duplicates.',
        );
    }

    public function testAttributesMergesPartsInOrder(): void
    {
        $theme = Theme::of(
            Part::class,
            static fn(Part $part): array|string => match ($part) {
                Part::MENU => '',
                Part::TABLE => [
                    'class' => 'table shared',
                    'role' => 'table',
                    'title' => 'first',
                ],
                Part::TABLE_STRIPED => [
                    'class' => 'shared striped',
                    'title' => 'last',
                ],
            },
        );

        self::assertSame(
            [
                'class' => 'table shared striped',
                'role' => 'table',
                'title' => 'last',
            ],
            $theme->attributes([Part::TABLE, Part::MENU, Part::TABLE_STRIPED]),
            'Classes must accumulate and later attributes must win.',
        );
        self::assertSame(
            [
                'class' => 'shared striped table',
                'title' => 'first',
                'role' => 'table',
            ],
            $theme->attributes([Part::TABLE_STRIPED, Part::TABLE]),
            'Order of the parts must decide.',
        );
    }

    /**
     * @param mixed[] $caller
     * @param mixed[] $expected
     */
    #[DataProviderExternal(ThemeProvider::class, 'callerAttributes')]
    public function testAttributesPrefersValuesOfCaller(array $caller, array $expected, string $rendered): void
    {
        $theme = Theme::compose()->with(
            Part::TABLE,
            [
                'aria-busy' => true,
                'data-menu' => 'theme',
                'title' => 'theme',
            ],
        );

        $attributes = $theme->attributes(Part::TABLE, $caller);

        self::assertSame(
            $expected,
            $attributes,
            'Attribute of the caller must replace the one of the theme.',
        );
        self::assertSame(
            $rendered,
            Attributes::render($attributes),
            'Each attribute must be written once, with the value of the caller.',
        );
    }

    public function testAttributesReturnsThoseOfCallerWithoutAnswer(): void
    {
        $theme = Theme::of(Part::class, static fn(Part $part): string|null => null);

        self::assertSame(
            [],
            $theme->attributes(Part::TABLE),
            'Part without an answer must have no attributes.',
        );
        self::assertSame(
            [],
            $theme->attributes([]),
            'No parts must have no attributes.',
        );
        self::assertSame(
            ['class' => 'own'],
            $theme->attributes([Part::TABLE, OtherPart::TABLE], ['class' => 'own']),
            'Attributes of the caller must be kept.',
        );
        self::assertSame(
            ['aria-busy' => 'true', 'title' => null],
            $theme->attributes([], ['aria' => ['busy' => true], 'title' => null]),
            "Attributes of the caller must have their full names, and keep a 'null', without a part too.",
        );
    }

    public function testClassesJoinsPartsInOrderWithoutRepeatingNames(): void
    {
        $theme = Theme::of(
            Part::class,
            static fn(Part $part): array|string => match ($part) {
                Part::MENU => ['role' => 'menu'],
                Part::TABLE => 'table shared',
                Part::TABLE_STRIPED => [
                    'class' => 'shared striped',
                    'title' => 'rows',
                ],
            },
        );

        self::assertSame(
            'table shared',
            $theme->classes(Part::TABLE),
            'One part must answer with its class names.',
        );
        self::assertSame(
            'table shared striped',
            $theme->classes(Part::TABLE, null, Part::MENU, Part::TABLE_STRIPED),
            "Names must accumulate in order, once each, skipping 'null' and parts without a class.",
        );
        self::assertSame(
            '',
            $theme->classes(Part::MENU, OtherPart::TABLE, null),
            'Parts without a class, or without an answer, must give an empty string.',
        );
        self::assertSame(
            '',
            $theme->classes(),
            'No part must give an empty string.',
        );
    }

    public function testComposeReplacesOnlyAnswersOfLaterThemes(): void
    {
        $base = Theme::of(
            Part::class,
            static fn(Part $part): string => "base-{$part->name}",
        );
        $partial = Theme::of(
            Part::class,
            static fn(Part $part): string|null => match ($part) {
                Part::TABLE => 'partial',
                default => null,
            },
        );

        $theme = Theme::compose($base, $partial);

        self::assertSame(
            ['class' => 'partial'],
            $theme->attributes(Part::TABLE),
            'Last answer must win.',
        );
        self::assertSame(
            ['class' => 'base-MENU'],
            $theme->attributes(Part::MENU),
            "Answer 'null' must keep the one of the earlier theme.",
        );
        self::assertSame(
            ['class' => 'base-TABLE'],
            $base->attributes(Part::TABLE),
            'Composed themes must not change.',
        );
    }

    public function testConfigureRunsOnlyRecipes(): void
    {
        $box = new Box()->attributes(['class' => 'own']);

        $theme = Theme::compose()
            ->with(
                Part::TABLE,
                'table',
            )
            ->with(
                Part::MENU,
                new Recipe(
                    Box::class,
                    'menu',
                    static fn(Box $box): Box => $box->icon('caret'),
                ),
            );

        self::assertSame(
            '<div class="own"><i class="caret"></i></div>',
            (string) $theme->configure($box, Part::TABLE, Part::MENU),
            'Attributes of the parts must not be added.',
        );
        self::assertSame(
            $box,
            $theme->configure($box, Part::TABLE, Part::TABLE_STRIPED),
            'Parts without a recipe must keep the instance.',
        );
    }

    /**
     * @param Closure(Theme): Theme $replace
     */
    #[DataProviderExternal(ThemeProvider::class, 'replacements')]
    public function testReplacingAnswerAlsoReplacesRecipe(Closure $replace): void
    {
        $theme = Theme::compose()->with(
            Part::MENU,
            new Recipe(
                Box::class,
                'pack',
                static fn(Box $box): Box => $box->icon('caret'),
            ),
        );

        self::assertSame(
            '<div class="application"></div>',
            (string) $replace($theme)->apply(new Box(), Part::MENU),
            'Recipe of the replaced answer must not run.',
        );
        self::assertSame(
            '<div class="pack"><i class="caret"></i></div>',
            (string) $theme->apply(new Box(), Part::MENU),
            'Original theme must keep its recipe.',
        );
    }

    public function testRequireReturnsSameThemeWhenEveryPartHasAnswer(): void
    {
        $theme = Theme::compose(
            Theme::of(
                Part::class,
                static fn(Part $part): string => $part === Part::MENU ? '' : 'pack',
            ),
            Theme::of(
                OtherPart::class,
                static fn(OtherPart $part): string => 'pack',
            ),
        );

        self::assertSame(
            $theme,
            $theme->require(Part::class, OtherPart::class),
            'Empty answer must count as an answer.',
        );
    }

    #[DataProviderExternal(ThemeProvider::class, 'attributesNotAllowed')]
    public function testThrowInvalidArgumentExceptionForAttributeNotAllowed(int|string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::ATTRIBUTE_NOT_ALLOWED->getMessage(Part::class, 'TABLE', $name),
        );

        Theme::compose()->with(Part::TABLE, [$name => 'value']);
    }

    public function testThrowInvalidArgumentExceptionForAttributeNotAllowedInPack(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::ATTRIBUTE_NOT_ALLOWED->getMessage(Part::class, 'MENU', 'style'),
        );

        Theme::of(Part::class, static fn(Part $part): array => ['class' => 'value', 'style' => 'color: red']);
    }

    public function testThrowInvalidArgumentExceptionForAttributeNotAllowedInRecipe(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::ATTRIBUTE_NOT_ALLOWED->getMessage(Part::class, 'MENU', 'onclick'),
        );

        Theme::compose()->with(
            Part::MENU,
            new Recipe(
                Box::class,
                ['onclick' => 'open()'],
                static fn(Box $box): Box => $box,
            ),
        );
    }

    /**
     * @param Closure(Box): Box $configure
     */
    #[DataProviderExternal(ThemeProvider::class, 'recipesNotAllowed')]
    public function testThrowInvalidArgumentExceptionWhenRecipeSetsAttributeNotAllowed(
        Closure $configure,
        string $name,
    ): void {
        $theme = Theme::compose()->with(
            Part::MENU,
            new Recipe(
                Box::class,
                [],
                $configure,
            ),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::ATTRIBUTE_NOT_ALLOWED->getMessage(Part::class, 'MENU', $name),
        );

        $theme->apply(new Box()->attributes(['style' => 'width: 10%']), Part::MENU);
    }

    public function testThrowLogicExceptionWhenRequiredPartsHaveNoAnswer(): void
    {
        $theme = Theme::compose()->with(Part::TABLE, 'table');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::PARTS_WITHOUT_ANSWER->getMessage(
                Part::class . "::MENU', '" . Part::class . "::TABLE_STRIPED', '" . OtherPart::class . '::TABLE',
            ),
        );

        $theme->require(Part::class, OtherPart::class);
    }

    public function testThrowUnhandledMatchErrorWhenPackMissesCase(): void
    {
        $this->expectException(UnhandledMatchError::class);

        Theme::of(Part::class, self::incompletePack(...));
    }

    public function testWithReplacesAnswerInNewTheme(): void
    {
        $theme = Theme::of(
            Part::class,
            static fn(Part $part): string => 'pack',
        );

        $changed = $theme
            ->with(
                Part::TABLE,
                'application',
            )
            ->with(
                Part::MENU,
                '',
            )
            ->with(
                OtherPart::TABLE,
                'added',
            );

        self::assertSame(
            ['class' => 'application'],
            $changed->attributes(Part::TABLE),
            'Answer must be replaced, not merged.',
        );
        self::assertSame(
            [],
            $changed->attributes(Part::MENU),
            'Empty answer must remove the one of the pack.',
        );
        self::assertSame(
            ['class' => 'pack'],
            $changed->attributes(Part::TABLE_STRIPED),
            'Other answers must be kept.',
        );
        self::assertSame(
            ['class' => 'added'],
            $changed->attributes(OtherPart::TABLE),
            'Part of a new enum must be answered.',
        );
        self::assertSame(
            ['class' => 'pack'],
            $theme->attributes(Part::TABLE),
            'Original theme must not change.',
        );
    }

    /**
     * Answers for one part only, as a pack does when its enum gains a case.
     *
     * @throws UnhandledMatchError if the part has no arm.
     */
    private static function incompletePack(Part $part): string
    {
        return match ($part) {
            Part::TABLE => 'table',
        };
    }
}
