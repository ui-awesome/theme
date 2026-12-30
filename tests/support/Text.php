<?php

declare(strict_types=1);

namespace uiawesome\theme\tests\support;

use Override;
use Stringable;

/**
 * Stub for a value object that converts to a string.
 */
final readonly class Text implements Stringable
{
    /**
     * Creates the value object.
     *
     * @param string $value Text that it converts to.
     */
    public function __construct(private string $value) {}

    /**
     * Returns the text.
     *
     * @return string Text of the value object.
     */
    #[Override]
    public function __toString(): string
    {
        return $this->value;
    }
}
