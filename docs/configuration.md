# Configuration

The package has no configuration files. A `Theme` holds the answers for the parts of one or more packages, and every
method that changes it returns a new theme.

| Method                                    | Effect                                                                                                                                                                 |
| ----------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Theme::of(string $parts, Closure)`       | Creates a theme with the answer of the closure for every case of an enum.                                                                                              |
| `Theme::compose(Theme ...$themes)`        | Joins themes. When several answer for a part, the last answer replaces the others.                                                                                     |
| `with(UnitEnum $part, $answer)`           | Replaces the answer for one part.                                                                                                                                      |
| `require(string ...$parts)`               | Throws `LogicException` when a case of the enums has no answer.                                                                                                        |
| `attributes($parts, array $attributes)`   | Returns the attributes of a part or list of parts, merged with those of the caller. A `null` of the caller removes the attribute of the theme and stays in the result. |
| `classes(...$parts)`                      | Returns the class names of the parts as one string, skipping a `null` part.                                                                                            |
| `apply(ThemeableInterface, UnitEnum ...)` | Adds the attributes of the parts to a component and runs their recipes.                                                                                                |
| `configure(ThemeableInterface, ...)`      | Runs only the recipes, for a component that merges the attributes itself.                                                                                              |

## Naming the parts

A part is a case of an enum that belongs to the package that renders it. Name what the element is, not how it looks:
`Part::SELECTED_ROW`, not `Part::BLUE_ROW`. Use one case for each variant, size or state, and pass the cases in the
order in which they apply.

```php
<?php

declare(strict_types=1);

use uiawesome\theme\Theme;

enum Button: string
{
    case BASE = 'btn';
    case LARGE = 'btn-lg';
    case PRIMARY = 'btn-primary';
}

$theme = Theme::of(Button::class, static fn(Button $part): string => $part->value);

echo $theme->attributes([Button::BASE, Button::PRIMARY, Button::LARGE])['class'];
// btn btn-primary btn-lg
```

## Missing answers

A part can lack an answer in two ways, and both fail while the application builds its theme:

- The `match` of a pack has no arm for a case, for example after the enum gained one. PHP throws `UnhandledMatchError`
  from `Theme::of()`, which asks for every case, and PHPStan reports it earlier.
- No pack covers an enum, or a pack returns `null` for a case. Call `require()` with the enums in use after composing.

`null` means that the theme does not know the part, and keeps the answer of an earlier theme. An empty string or array
is an answer: it replaces the earlier one and adds nothing. Without `require()`, a part without an answer adds nothing.

## Order

| Attributes | Rule                                                                                   |
| ---------- | -------------------------------------------------------------------------------------- |
| `class`    | Classes accumulate without duplicates: those of the parts in order, then the caller's. |
| Any other  | The last value wins, and the caller comes last. `null` from the caller removes it.     |

An empty string from the caller wins as any other value does, and renders only in attributes where it has a meaning,
such as `alt=""`. The rule also holds when the caller groups its values. `['data' => ['page' => 2]]` replaces a
`data-page` of the theme and keeps its other `data-*` attributes. The result has the full names, such as `data-page`,
and no `null` values. It is the rule of `Attributes::merge()` of `ui-awesome/html-helper`, for attributes that no theme
answers for.

`apply()` works at once: the attributes that the component already has count as defaults, and the theme replaces them,
except `class`, where its names are added to those of the component. A component with setters should not depend on when
`theme()` is called. It keeps the theme and the parts, and when it renders it calls `attributes()`, adds its own
attributes on top, and passes itself to `configure()`. The elements of `ui-awesome/html-core` do this, so their setters
win in any order.

## What a theme can set

A theme sets presentational attributes. These rules keep its markup valid and safe under a content security policy that
forbids inline styles and scripts:

- `style` and event handlers such as `onclick` are rejected with `InvalidArgumentException` when the answer is created.
  The check also covers the attributes that a recipe sets on its component. It does not look inside the components that
  the recipe creates.
- A name that is not an attribute name is rejected too, because a renderer would drop it.
- Boolean values of `aria-*` and `data-*` attributes become the text `true` or `false`, as ARIA requires.

Attributes that scripts or assistive technology depend on, such as the `data-*` hooks of a widget or `aria-expanded`,
belong to the widget. It passes them as the caller to `Theme::attributes()`, so a theme cannot replace them. A component
that is themed with `Theme::apply()` writes them last when it renders, after everything a theme or a recipe set.

## Recipes

A recipe is for a component whose look needs more than the attributes of its main element.

```php
new Recipe(
    Alert::class,
    'alert alert-dismissible',
    static fn(Alert $alert): Alert => $alert->closeButtonClass('btn-close'),
);
```

The first argument is the class of the component, the second one holds the attributes of the part, and the closure adds
the rest. State an empty value when the main element needs no attributes. The closure can take the theme as a second
argument, to theme the components that it creates. The attributes of every part come before the first recipe.

The component must implement `ThemeableInterface`, which has two methods: `attributes()` and `getAttributes()`. PHPStan
checks the closure against the class of the component. A recipe applied to another component throws `LogicException`.

## Color modes

A theme answers with the same classes in light and dark mode. It never sees the mode of the browser, so it must not
answer with a color that belongs to one mode. The value goes in a stylesheet, as a custom property, and the theme
answers with the class that selects it.

The Bootstrap 5 theme of [`yii2-extensions/grid`](https://github.com/yii2-extensions/grid) shows why. `table-light`
looks right for a row that introduces a group, but it is a fixed color: in dark mode the row stays a light band across a
dark page.

```php
// Breaks dark mode: the class is a color.
Element::GROUP_HEADER => 'table-light fw-semibold',

// Follows the mode: the container names the theme, and the stylesheet knows its colors.
Element::CONTAINER => 'grid-container grid-bootstrap5',
Element::GROUP_HEADER => 'fw-semibold',
```

```css
/* The widget uses its own property and has a default for it. */
[data-grid] {
  --grid-group-background: #e9edf2;
}

[data-grid] tr[data-grid-group-header] {
  --bs-table-bg: var(--grid-group-background);
}

/* The class of the theme maps the property to a variable that Bootstrap changes with `data-bs-theme`. */
[data-grid].grid-bootstrap5 {
  --grid-group-background: var(--bs-secondary-bg);
}
```

Classes that a framework defines with its own variables, such as `text-body-secondary` or `bg-body-tertiary`, follow the
mode and are safe to answer with.

## Long-running workers

A theme holds every answer from the moment it is created and has no static or global state. Create it once for the
process, for example as a singleton of a container, and share it between requests. `with()` and `compose()` return new
themes, so a request cannot change the shared one.

[Back to documentation](../README.md#documentation)
