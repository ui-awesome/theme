<?php

declare(strict_types=1);

namespace uiawesome\theme\benchmarks\support;

/**
 * Parts of a data table with a toolbar, a menu and a pager.
 */
enum Part: string
{
    /**
     * Cell with text aligned to the end.
     */
    case CELL_END = 'cell-end';

    /**
     * Cell with text aligned to the start.
     */
    case CELL_START = 'cell-start';

    /**
     * Menu of the toolbar, whose look needs more than attributes.
     */
    case MENU = 'menu';

    /**
     * List of page links.
     */
    case PAGER = 'pager';

    /**
     * Entry of the current page.
     */
    case PAGER_ACTIVE = 'pager-active';

    /**
     * Entry of the page list.
     */
    case PAGER_ITEM = 'pager-item';

    /**
     * Link of a page entry.
     */
    case PAGER_LINK = 'pager-link';

    /**
     * Text with the number of rows.
     */
    case SUMMARY = 'summary';

    /**
     * Table element.
     */
    case TABLE = 'table';

    /**
     * Table that marks the row under the pointer.
     */
    case TABLE_HOVER = 'table-hover';

    /**
     * Table with alternating row backgrounds.
     */
    case TABLE_STRIPED = 'table-striped';

    /**
     * Container of the toolbar items.
     */
    case TOOLBAR = 'toolbar';
}
