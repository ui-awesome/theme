<?php

declare(strict_types=1);

namespace uiawesome\theme;

use Closure;
use InvalidArgumentException;
use LogicException;
use uiawesome\html\helper\{Attributes, CSSClass};
use uiawesome\theme\exception\Message;
use UnitEnum;

use function count;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function preg_match;

/**
 * Answers how the parts of components, templates and widgets look.
 *
 * A part is an enum case, so every package names its own parts. The answer for a part is a list of CSS classes, an
 * array of HTML attributes, or a {@see Recipe}, which has attributes too and also configures a component.
 *
 * A theme is immutable and holds every answer from the moment it is created, so requests can share an instance. It
 * cannot set the `style` attribute or event handlers. Values that depend on the color mode belong in a stylesheet, as
 * custom properties scoped to a class that the theme answers.
 */
final readonly class Theme
{
    /**
     * Regular expression for the names that a theme can set: attribute names, except `style` and event handlers.
     */
    private const string ATTRIBUTE_NAME_PATTERN = '/^(?!on|style$)[a-z_][a-z0-9_-]*$/iD';

    /**
     * Creates a theme from its answers.
     *
     * @param array $answers Attributes and recipe of every answered part, indexed by enum class and case name.
     *
     * @phpstan-param array<
     *   class-string<UnitEnum>,
     *   array<string, array{attributes: mixed[], recipe: Recipe|null}>,
     * > $answers
     */
    private function __construct(private array $answers) {}

    /**
     * Applies the answers for the parts to a component.
     *
     * The attributes of every part come first, in order: classes join the ones that the component has, and any other
     * attribute replaces its value. The recipes run next, as {@see Theme::configure()} describes. A part without an
     * answer leaves the component unchanged.
     *
     * @param ThemeableInterface $component Component to theme.
     * @param UnitEnum ...$parts Parts that the component represents.
     *
     * @throws InvalidArgumentException if a recipe sets the `style` attribute or an event handler on the component.
     * @throws LogicException if a recipe is for another component, or if it returns one of another class.
     *
     * @return ThemeableInterface Themed component.
     *
     * @phpstan-template T of ThemeableInterface
     *
     * @phpstan-param T $component
     *
     * @phpstan-return T
     */
    public function apply(ThemeableInterface $component, UnitEnum ...$parts): ThemeableInterface
    {
        $attributes = $this->attributes($parts);

        if ($attributes !== []) {
            $class = $component->getAttributes()['class'] ?? null;
            $component = $component->attributes(
                $class === null ? $attributes : Attributes::merge(['class' => $class], $attributes),
            );
        }

        return $this->configure($component, ...$parts);
    }

    /**
     * Returns the attributes of the parts, merged with the attributes of the caller.
     *
     * Classes accumulate: first those of the parts, in order, then those of the caller. For any other attribute the
     * last value wins, so an attribute of the caller always replaces the one of the theme, and `null` removes it.
     * {@see Attributes::merge()} defines the rule. A `null` of the caller stays in the result, because the HTML helper
     * of a framework can give the key a meaning: no helper renders it.
     *
     * The answer for the same arguments is always the same. Ask once for each column or kind of cell of a large table,
     * not once for each cell.
     *
     * @param array|UnitEnum $parts Part, or list of parts to merge in order.
     * @param array $attributes Attributes of the caller.
     *
     * @return array HTML attributes under their full names, with the `null` values of the caller; empty when neither the
     * theme nor the caller has any.
     *
     * @phpstan-param array<UnitEnum>|UnitEnum $parts
     * @phpstan-param mixed[] $attributes
     *
     * @phpstan-return mixed[]
     */
    public function attributes(array|UnitEnum $parts, array $attributes = []): array
    {
        $layers = [];

        foreach (is_array($parts) ? $parts : [$parts] as $part) {
            $layers[] = $this->answers[$part::class][$part->name]['attributes'] ?? [];
        }

        if ($attributes === [] && count($layers) === 1) {
            // an answer is merged already, and a table can ask for the same one in every cell
            // Equivalent mutant: the merge below returns the same answer, only slower.
            // @infection-ignore ReturnRemoval
            return $layers[0];
        }

        $merged = Attributes::merge(...[...$layers, $attributes]);

        if (in_array(null, $attributes, true)) {
            // the helper of a framework can read the key: in Yii, `'id' => null` asks for no generated ID
            foreach ($attributes as $name => $value) {
                if ($value === null && isset($merged[$name]) === false) {
                    $merged[$name] = null;
                }
            }
        }

        return $merged;
    }

    /**
     * Returns the class names of the parts, for the places that take a class and not an array of attributes.
     *
     * The names accumulate in the order of the parts, as in {@see attributes()}, and a `null` part is skipped, so a
     * part that depends on a condition needs no filter.
     *
     * Usage example:
     * ```php
     * $pager = ['activePageCssClass' => $theme->classes(Part::PAGE_ACTIVE)];
     * $cell = $theme->classes(Part::CELL, $numeric ? Part::CELL_NUMBER : null);
     * ```
     *
     * @param UnitEnum|null ...$parts Parts to read, in order.
     *
     * @return string Class names separated by a space, or `''` when no part has one.
     */
    public function classes(UnitEnum|null ...$parts): string
    {
        $classes = [];

        foreach ($parts as $part) {
            $class = $part === null ? null : $this->answers[$part::class][$part->name]['attributes']['class'] ?? null;

            if (is_string($class)) {
                $classes[] = $class;
            }
        }

        return CSSClass::toString(implode(' ', $classes));
    }

    /**
     * Joins themes into one that answers for the parts of all of them.
     *
     * @param self ...$themes Themes to join; when several answer for a part, the last answer replaces the others.
     *
     * @return self Theme with the answers of every theme, or without answers when there are no themes.
     */
    public static function compose(self ...$themes): self
    {
        $answers = [];

        foreach ($themes as $theme) {
            foreach ($theme->answers as $parts => $cases) {
                $answers[$parts] = [...$answers[$parts] ?? [], ...$cases];
            }
        }

        return new self($answers);
    }

    /**
     * Runs the recipes of the parts on a component, in order, without adding the attributes of the parts.
     *
     * A component that takes a theme when it renders calls it after merging {@see Theme::attributes()} with its own
     * attributes, so every recipe sees the final state.
     *
     * @param ThemeableInterface $component Component to configure.
     * @param UnitEnum ...$parts Parts that the component represents.
     *
     * @throws InvalidArgumentException if a recipe sets the `style` attribute or an event handler on the component.
     * @throws LogicException if a recipe is for another component, or if it returns one of another class.
     *
     * @return ThemeableInterface Configured component, or the same instance when no part has a recipe.
     *
     * @phpstan-template T of ThemeableInterface
     *
     * @phpstan-param T $component
     *
     * @phpstan-return T
     */
    public function configure(ThemeableInterface $component, UnitEnum ...$parts): ThemeableInterface
    {
        foreach ($parts as $part) {
            $recipe = $this->answers[$part::class][$part->name]['recipe'] ?? null;

            if ($recipe !== null) {
                $before = $component->getAttributes();
                $component = $recipe->configure($component, $this, $part);

                foreach ($component->getAttributes() as $name => $value) {
                    if ($value !== ($before[$name] ?? null)) {
                        self::rejectName($part, $name);
                    }
                }
            }
        }

        return $component;
    }

    /**
     * Creates a theme that answers for the cases of an enum.
     *
     * The closure runs once for every case, before this method returns, so a `match` without an arm for a case fails
     * here and not while a page renders.
     *
     * @param string $parts Enum class whose cases name the parts.
     * @param Closure $answer Closure that returns the answer for a case: CSS classes, attributes or a recipe, or `null`
     * to leave the part without an answer.
     *
     * @throws InvalidArgumentException if an answer has a key that is not an attribute name, the `style` attribute or
     * an event handler.
     *
     * @return self Theme with the answers for the enum.
     *
     * @phpstan-template T of UnitEnum
     *
     * @phpstan-param class-string<T> $parts
     * @phpstan-param Closure(T): (mixed[]|Recipe|string|null) $answer
     */
    public static function of(string $parts, Closure $answer): self
    {
        $answers = [];

        foreach ($parts::cases() as $part) {
            $value = $answer($part);

            if ($value !== null) {
                $answers[$part->name] = self::normalize($part, $value);
            }
        }

        return new self([$parts => $answers]);
    }

    /**
     * Requires an answer for every case of the enums.
     *
     * Call it where the application composes its theme, with the enums of the packages in use, so a part that no theme
     * answers for fails there and not while a page renders.
     *
     * @param string ...$parts Enum classes whose cases name the parts.
     *
     * @throws LogicException if a part has no answer. An empty answer is an answer.
     *
     * @return self Current theme.
     *
     * @phpstan-param class-string<UnitEnum> ...$parts
     */
    public function require(string ...$parts): self
    {
        $missing = [];

        foreach ($parts as $enum) {
            foreach ($enum::cases() as $part) {
                if (isset($this->answers[$enum][$part->name]) === false) {
                    $missing[] = "{$enum}::{$part->name}";
                }
            }
        }

        return $missing === []
            ? $this
            : throw new LogicException(
                Message::PARTS_WITHOUT_ANSWER->getMessage(implode("', '", $missing)),
            );
    }

    /**
     * Replaces the answer for a part.
     *
     * @param UnitEnum $part Part to answer for.
     * @param array|Recipe|string $answer Attributes, recipe or CSS classes; an empty value adds nothing to the part.
     *
     * @throws InvalidArgumentException if the answer has a key that is not an attribute name, the `style` attribute or an
     * event handler.
     *
     * @return self New theme with the answer; the current instance does not change.
     *
     * @phpstan-param mixed[]|Recipe|string $answer
     */
    public function with(UnitEnum $part, array|Recipe|string $answer): self
    {
        $answers = $this->answers;

        $answers[$part::class][$part->name] = self::normalize($part, $answer);

        return new self($answers);
    }

    /**
     * Converts an answer to its attributes and its recipe, and rejects the attributes that a theme cannot set.
     *
     * @throws InvalidArgumentException if the answer has an attribute that a theme cannot set.
     *
     * @phpstan-param mixed[]|Recipe|string $answer
     *
     * @phpstan-return array{attributes: mixed[], recipe: Recipe|null}
     */
    private static function normalize(UnitEnum $part, array|Recipe|string $answer): array
    {
        $recipe = $answer instanceof Recipe ? $answer : null;
        $values = $answer instanceof Recipe ? $answer->attributes : $answer;

        if (is_string($values)) {
            // most answers are class names: they need no more than their own normalization
            $class = CSSClass::toString($values);

            return [
                'attributes' => $class === '' ? [] : ['class' => $class],
                'recipe' => $recipe,
            ];
        }

        foreach ($values as $name => $value) {
            self::rejectName($part, $name);
        }

        return [
            'attributes' => Attributes::merge($values),
            'recipe' => $recipe,
        ];
    }

    /**
     * Rejects a name that is not an attribute name, the `style` attribute and event handlers.
     *
     * @throws InvalidArgumentException if a theme cannot set the attribute.
     */
    private static function rejectName(UnitEnum $part, int|string $name): void
    {
        if (preg_match(self::ATTRIBUTE_NAME_PATTERN, (string) $name) !== 1) {
            throw new InvalidArgumentException(
                Message::ATTRIBUTE_NOT_ALLOWED->getMessage($part::class, $part->name, $name),
            );
        }
    }
}
