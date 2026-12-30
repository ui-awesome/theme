<?php

declare(strict_types=1);

namespace uiawesome\theme;

use Closure;
use LogicException;
use uiawesome\theme\exception\Message;
use UnitEnum;

use function get_debug_type;

/**
 * Answers for a part whose look needs more than attributes, such as a nested icon or the classes of inner elements.
 *
 * A recipe always states the attributes of the part, so {@see Theme::attributes()} answers for every part, in a template
 * as well as in a component. The closure adds what only a component can do.
 *
 * @template-covariant T of ThemeableInterface = ThemeableInterface
 */
final readonly class Recipe
{
    /**
     * Creates a recipe for a component.
     *
     * @param string $component Class or interface of the components that the recipe configures.
     * @param array|string $attributes Attributes or CSS classes of the part; an empty value when it has none.
     * @param Closure $configure Closure that receives the component, with the attributes already added, and the theme
     * in use, and returns the configured component.
     *
     * @phpstan-param class-string<T> $component
     * @phpstan-param mixed[]|string $attributes
     * @phpstan-param Closure(T, Theme): T $configure
     */
    public function __construct(
        private string $component,
        public array|string $attributes,
        private Closure $configure,
    ) {}

    /**
     * Configures a component.
     *
     * @param ThemeableInterface $component Component to configure.
     * @param Theme $theme Theme in use, for the parts nested in the component.
     * @param UnitEnum $part Part that the recipe answers for, named in the exceptions.
     *
     * @throws LogicException if the recipe is for another component, or if it returns one of another class.
     *
     * @return ThemeableInterface Configured component.
     *
     * @phpstan-template C of ThemeableInterface
     *
     * @phpstan-param C $component
     *
     * @phpstan-return C
     */
    public function configure(ThemeableInterface $component, Theme $theme, UnitEnum $part): ThemeableInterface
    {
        if (($component instanceof $this->component) === false) {
            throw new LogicException(
                Message::RECIPE_COMPONENT_NOT_SUPPORTED->getMessage(
                    $part::class,
                    $part->name,
                    $this->component,
                    $component::class,
                ),
            );
        }

        $configured = ($this->configure)($component, $theme);

        if (($configured instanceof $component) === false) {
            throw new LogicException(
                Message::RECIPE_MUST_RETURN_COMPONENT->getMessage(
                    $part::class,
                    $part->name,
                    $component::class,
                    get_debug_type($configured),
                ),
            );
        }

        return $configured;
    }
}
