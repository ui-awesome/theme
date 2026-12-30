<?php

declare(strict_types=1);

namespace uiawesome\theme\tests;

use LogicException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use uiawesome\theme\exception\Message;
use uiawesome\theme\{Recipe, Theme};
use uiawesome\theme\tests\support\{Box, Card, Part};

/**
 * Unit tests for the {@see Recipe} class.
 */
#[Group('theme')]
final class RecipeTest extends TestCase
{
    public function testConfigureAcceptsComponentOfDerivedClass(): void
    {
        $recipe = new Recipe(
            Box::class,
            [],
            static fn(Box $box): Box => $box->icon('caret'),
        );

        self::assertSame(
            '<div><i class="caret"></i></div>',
            (string) $recipe->configure(new Card(), Theme::compose(), Part::MENU),
            'Component must be configured.',
        );
    }

    public function testConfigureReturnsInstanceOfRecipe(): void
    {
        $card = new Card();
        $recipe = new Recipe(
            Box::class,
            [],
            static fn(Box $box): Box => $card,
        );

        self::assertSame(
            $card,
            $recipe->configure(new Box(), Theme::compose(), Part::MENU),
            'Instance of a derived class must be accepted.',
        );
    }

    public function testThrowLogicExceptionForComponentOfOtherClass(): void
    {
        $recipe = new Recipe(
            Card::class,
            [],
            static fn(Card $card): Card => $card,
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::RECIPE_COMPONENT_NOT_SUPPORTED->getMessage(Part::class, 'MENU', Card::class, Box::class),
        );

        $recipe->configure(new Box(), Theme::compose(), Part::MENU);
    }

    public function testThrowLogicExceptionWhenRecipeReturnsNoComponent(): void
    {
        // built through reflection: static analysis rejects a closure that does not return the component
        $recipe = new ReflectionClass(Recipe::class)->newInstance(
            Card::class,
            [],
            static fn(Card $card): mixed => null,
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::RECIPE_MUST_RETURN_COMPONENT->getMessage(Part::class, 'MENU', Card::class, 'null'),
        );

        $recipe->configure(new Card(), Theme::compose(), Part::MENU);
    }

    public function testThrowLogicExceptionWhenRecipeReturnsOtherClass(): void
    {
        $recipe = new Recipe(
            Box::class,
            [],
            static fn(Box $box): Box => new Box(),
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::RECIPE_MUST_RETURN_COMPONENT->getMessage(Part::class, 'MENU', Card::class, Box::class),
        );

        $recipe->configure(new Card(), Theme::compose(), Part::MENU);
    }
}
