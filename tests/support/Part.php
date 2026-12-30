<?php

declare(strict_types=1);

namespace uiawesome\theme\tests\support;

/**
 * Stub for the parts of a widget that a theme answers for.
 */
enum Part
{
    /**
     * Menu whose look needs more than attributes.
     */
    case MENU;

    /**
     * Table element.
     */
    case TABLE;

    /**
     * Table with alternating row backgrounds.
     */
    case TABLE_STRIPED;
}
