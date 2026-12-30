<?php

declare(strict_types=1);

namespace uiawesome\theme\benchmarks\support;

use Override;
use Stringable;
use uiawesome\html\helper\Attributes;
use uiawesome\theme\ThemeableInterface;

/**
 * Themeable component with one inner element, built as consumer packages build theirs.
 */
final class Menu implements Stringable, ThemeableInterface
{
    /**
     * @var mixed[] Attributes of the menu.
     */
    private array $attributes = [];
    /**
     * CSS classes of the button that opens the menu.
     */
    private string $toggleClass = '';

    /**
     * Returns the markup of the menu.
     *
     * @return string HTML of the menu.
     */
    #[Override]
    public function __toString(): string
    {
        return '<details'
            . Attributes::render($this->attributes)
            . "><summary class=\"{$this->toggleClass}\">Export"
            . '</summary></details>';
    }

    /**
     * Adds attributes to the menu.
     *
     * @param mixed[] $values Attribute values indexed by attribute name.
     *
     * @return static New instance with the attributes.
     */
    #[Override]
    public function attributes(array $values): static
    {
        $new = clone $this;
        $new->attributes = [...$new->attributes, ...$values];

        return $new;
    }

    /**
     * Returns the attributes of the menu.
     *
     * @return mixed[] Attribute values indexed by attribute name.
     */
    #[Override]
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Sets the CSS classes of the button that opens the menu.
     *
     * @param string $class CSS classes of the button.
     *
     * @return static New instance with the classes.
     */
    public function toggleClass(string $class): static
    {
        $new = clone $this;
        $new->toggleClass = $class;

        return $new;
    }
}
