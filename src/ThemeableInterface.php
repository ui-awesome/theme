<?php

declare(strict_types=1);

namespace uiawesome\theme;

/**
 * Defines what an object needs to be themed: HTML attributes that can be read and added without changing the instance.
 *
 * The attributes are those of the main element that the object renders.
 */
interface ThemeableInterface
{
    /**
     * Adds attributes to the element.
     *
     * An attribute that the element already has is replaced, and any other attribute is kept. A class can join the ones
     * there instead, because {@see Theme::apply()} passes them too.
     *
     * @param mixed[] $values Attribute values indexed by attribute name; `null` removes the attribute.
     *
     * @return static New instance with the attributes.
     */
    public function attributes(array $values): static;

    /**
     * Returns the attributes of the element.
     *
     * @return mixed[] Attribute values indexed by attribute name.
     */
    public function getAttributes(): array;
}
