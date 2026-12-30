<?php

declare(strict_types=1);

namespace uiawesome\theme\exception;

use function sprintf;

/**
 * Defines exception message templates.
 *
 * Use {@see Message::getMessage()} to format the template with `sprintf()` arguments.
 */
enum Message: string
{
    /**
     * Error when a theme sets the `style` attribute, an event handler or a name that is not an attribute.
     */
    case ATTRIBUTE_NOT_ALLOWED = "Theme answer for '%s::%s' cannot set the attribute '%s'.";

    /**
     * Error when a theme is required to answer for parts that it does not know.
     */
    case PARTS_WITHOUT_ANSWER = "Theme has no answer for '%s'.";

    /**
     * Error when a recipe is applied to a component of another class.
     */
    case RECIPE_COMPONENT_NOT_SUPPORTED = "Theme recipe for '%s::%s' configures '%s'; '%s' given.";

    /**
     * Error when a recipe returns a component of another class.
     */
    case RECIPE_MUST_RETURN_COMPONENT = "Theme recipe for '%s::%s' must return an instance of '%s'; '%s' returned.";

    /**
     * Returns the message with its arguments.
     *
     * @param int|string ...$arguments Values for the placeholders of the template, in order.
     *
     * @return string Formatted message.
     */
    public function getMessage(int|string ...$arguments): string
    {
        return sprintf($this->value, ...$arguments);
    }
}
