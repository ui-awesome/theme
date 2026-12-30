<?php

declare(strict_types=1);

namespace uiawesome\theme\tests\support;

use Override;
use Stringable;
use uiawesome\html\helper\{AttributeBag, Attributes};
use uiawesome\theme\ThemeableInterface;

/**
 * Stub for a component that renders a `<div>` element with an optional icon.
 */
class Box implements Stringable, ThemeableInterface
{
    /**
     * @var mixed[] Attributes of the `<div>` element.
     */
    private array $attributes = [];
    /**
     * CSS class of the icon, or an empty string to render none.
     */
    private string $icon = '';

    /**
     * Returns the markup of the component.
     *
     * @return string HTML of the `<div>` element.
     */
    #[Override]
    public function __toString(): string
    {
        $attributes = Attributes::render($this->attributes);

        $icon = $this->icon === '' ? '' : "<i class=\"{$this->icon}\"></i>";

        return "<div{$attributes}>{$icon}</div>";
    }

    /**
     * Adds attributes to the `<div>` element.
     *
     * @param mixed[] $values Attribute values indexed by attribute name; `null` removes the attribute.
     *
     * @return static New instance with the attributes.
     */
    #[Override]
    public function attributes(array $values): static
    {
        $new = clone $this;
        AttributeBag::setMany($new->attributes, $values);

        return $new;
    }

    /**
     * Returns the attributes of the `<div>` element.
     *
     * @return mixed[] Attribute values indexed by attribute name.
     */
    #[Override]
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Sets the CSS class of the icon.
     *
     * @param string $class CSS class of the icon.
     *
     * @return static New instance with the icon.
     */
    public function icon(string $class): static
    {
        $new = clone $this;
        $new->icon = $class;

        return $new;
    }
}
