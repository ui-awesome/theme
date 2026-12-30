# Usage examples

One theme serves every kind of code that produces markup. The [README](../README.md#usage) walks through an order page
that uses the same theme in elements, components, form fields, bulk markup and the views of a framework, with the
packages that provide each one.

The examples here need only this package. They show what happens underneath: how a component of your own accepts a
theme, how a template asks for attributes, how a widget asks once for each column, and how an application overrides a
theme package. They write their markup by hand so that nothing else has to be installed; in an application, prefer the
elements and functions shown in the README.

The examples use this enum and theme:

```php
enum Part
{
    case BADGE;
    case MENU;
    case NUMBER;
    case TABLE;
}

$theme = Theme::of(
    Part::class,
    static fn(Part $part): Recipe|string => match ($part) {
        Part::BADGE => 'badge text-bg-success',
        Part::MENU => new Recipe(
            Menu::class,
            'dropdown',
            static fn(Menu $menu): Menu => $menu->toggleClass('btn dropdown-toggle'),
        ),
        Part::NUMBER => 'text-end',
        Part::TABLE => 'table align-middle',
    },
);
```

## Component

A component is an immutable object with setters. It implements `ThemeableInterface`, and `Theme::apply()` returns a
themed copy. The recipe reaches the inner element, which attributes alone cannot do.

```php
<?php

declare(strict_types=1);

use uiawesome\theme\{Recipe, Theme, ThemeableInterface};
use uiawesome\html\helper\Attributes;

enum Part
{
    case MENU;
}

final class Menu implements Stringable, ThemeableInterface
{
    private array $attributes = [];
    private string $toggleClass = '';

    public function __toString(): string
    {
        // The hook of the script goes last, so no theme can replace it.
        $attributes = Attributes::render([...$this->attributes, 'data-menu' => 'export']);

        return "<details{$attributes}><summary class=\"{$this->toggleClass}\">Export</summary></details>";
    }

    public function attributes(array $values): static
    {
        $new = clone $this;
        $new->attributes = [...$this->attributes, ...$values];

        return $new;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function toggleClass(string $class): static
    {
        $new = clone $this;
        $new->toggleClass = $class;

        return $new;
    }
}

$theme = Theme::compose()->with(
    Part::MENU,
    new Recipe(
        Menu::class,
        'dropdown',
        static fn(Menu $menu): Menu => $menu->toggleClass('btn dropdown-toggle'),
    ),
);

echo $theme->apply(new Menu(), Part::MENU);
// <details class="dropdown" data-menu="export"><summary class="btn dropdown-toggle">Export</summary></details>
```

The elements of `ui-awesome/html-core` already implement the interface and have a shortcut:
`$tag->theme($theme, Part::MENU)`. They ask the theme when they render, so their setters win before and after that call.

## Template

A template asks for attributes and passes its own. It can use every part, also one with a recipe.

```php
<?php

declare(strict_types=1);

use uiawesome\theme\{Recipe, Theme, ThemeableInterface};
use uiawesome\html\helper\Attributes;

enum Part
{
    case BADGE;
    case MENU;
}

$theme = Theme::of(
    Part::class,
    static fn(Part $part): Recipe|string => match ($part) {
        Part::BADGE => 'badge text-bg-success',
        Part::MENU => new Recipe(
            ThemeableInterface::class,
            'dropdown',
            static fn(ThemeableInterface $menu): ThemeableInterface => $menu,
        ),
    },
);

echo '<span' . Attributes::render($theme->attributes(Part::BADGE, ['class' => 'ms-2', 'id' => 'state'])) . '>on</span>';
// <span class="badge text-bg-success ms-2" id="state">on</span>

echo '<details' . Attributes::render($theme->attributes(Part::MENU, ['open' => true])) . '></details>';
// <details class="dropdown" open></details>
```

Any renderer that takes an attributes array works, such as `yii\helpers\Html::tag()`.

## Widget

A widget that renders many elements asks once for each column or kind of cell and reuses the answer. In a table of 50
rows and 8 columns, that is 8 questions instead of 400, and the table renders about four times faster.

```php
<?php

declare(strict_types=1);

use uiawesome\theme\Theme;
use uiawesome\html\helper\{Attributes, Encode};

enum Part
{
    case NUMBER;
    case TABLE;
}

final readonly class Report implements Stringable
{
    /**
     * @param array<string, Part|null> $columns Part of the cells of each column, indexed by column name.
     * @param list<array<string, string>> $rows Cell texts of each row, indexed by column name.
     */
    public function __construct(private Theme $theme, private array $columns, private array $rows) {}

    public function __toString(): string
    {
        $cells = array_map(
            fn(Part|null $part): string => $part === null ? '' : Attributes::render($this->theme->attributes($part)),
            $this->columns,
        );
        $body = '';

        foreach ($this->rows as $row) {
            $body .= '<tr>';

            foreach ($cells as $column => $attributes) {
                $body .= "<td{$attributes}>" . Encode::content($row[$column]) . '</td>';
            }

            $body .= '</tr>';
        }

        // The hook of the script belongs to the widget, so no theme can replace it.
        $table = Attributes::render($this->theme->attributes(Part::TABLE, ['data-report' => 'visits']));

        return "<table{$table}><tbody>{$body}</tbody></table>";
    }
}

$theme = Theme::of(
    Part::class,
    static fn(Part $part): string => match ($part) {
        Part::NUMBER => 'text-end',
        Part::TABLE => 'table align-middle',
    },
)->require(Part::class);

echo new Report($theme, ['page' => null, 'visits' => Part::NUMBER], [['page' => 'Home', 'visits' => '120']]);
// <table class="table align-middle" data-report="visits"><tbody><tr><td>Home</td><td class="text-end">120</td></tr></tbody></table>
```

## Application overrides

An application replaces the answer for one part. To add to the answer instead, ask for it first.

```php
<?php

declare(strict_types=1);

use uiawesome\theme\Theme;

enum Part
{
    case NUMBER;
    case TABLE;
}

$pack = Theme::of(Part::class, static fn(Part $part): string => $part === Part::TABLE ? 'table' : 'text-end');
$theme = $pack
    ->with(Part::NUMBER, 'text-center')
    ->with(Part::TABLE, $pack->attributes(Part::TABLE, ['class' => 'table-sm']));

echo $theme->attributes(Part::NUMBER)['class'] . ', ' . $theme->attributes(Part::TABLE)['class'];
// text-center, table table-sm
```

[Back to documentation](../README.md#documentation)
