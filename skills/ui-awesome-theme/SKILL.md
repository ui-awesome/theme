---
name: ui-awesome-theme
description: Use when naming the themeable parts of a PHP widget or component, writing or composing themes, or adding recipes with ui-awesome/theme. Not for rendering HTML elements, writing stylesheets, choosing a CSS framework, or theming a CMS or an application layout.
license: BSD-3-Clause
---

# Theme widgets and components with one object

## Resolve the actual package

Inspect the installed package path, reference and PHP constraint before choosing an API. This checkout requires PHP
^8.4. Compare Composer installed metadata, the lockfile and actual source; modified or path repositories may differ from
a published revision. A skill installation does not install runtime dependencies.

Start with `src/Theme.php`, `src/Recipe.php` and `src/ThemeableInterface.php`. Guides may be excluded from Composer
archives: use the installed source or the documentation of the matching revision, not an assumed latest API.

## Package-specific workflow

- Give each widget package its own enum of parts. Name what the element is (`SELECTED_ROW`), not how it looks. Use one
  case for each variant, size or state. Do not add string keys, a registry or a global current theme.

- Write a pack with `Theme::of(Part::class, static fn(Part $part): string => match ($part) { ... })` and no `default`
  arm, so a new case fails when the theme is created. A pack that leaves parts to another theme declares `string|null`
  and returns `null` for them.

- Join packs with `Theme::compose()`, override single parts with `with()`, and finish with `require()` and every enum in
  use. Create the theme once and share it.

- In templates and widgets call `$theme->attributes($parts, $own)` and render the result with any renderer that takes an
  attributes array. In a table, ask once for each column, not for each cell.

- In components implement `ThemeableInterface`. Keep the theme and the parts, and when the component renders merge
  `$theme->attributes($parts)` below its own attributes and call `$theme->configure($component, ...$parts)`, so the
  order of the setters does not matter. `BaseTag` of `ui-awesome/html-core` does it. `$theme->apply()` does both steps
  at once on a finished object. Use a `Recipe` only when the look needs more than the attributes of the main element,
  and state those attributes in its second argument.

- Pass `data-*` hooks and ARIA state as the caller. Put colors that depend on the color mode in a stylesheet, as custom
  properties scoped to a class that the theme answers.

## Intended contracts that look like bugs

Do not "fix" these; they are documented behavior covered by tests.

- A part without an answer adds nothing in `attributes()`, `apply()` and `configure()`. `Theme::require()` is where it
  fails.
- `null` from the closure of `Theme::of()` keeps the answer of an earlier composed theme. An empty string or array
  replaces it.
- A later answer replaces the earlier one as a whole, with its recipe. Answers are not merged between themes.
- `attributes()` returns the attributes that a recipe states, and never runs its closure.
- In `attributes()` the caller wins. In `apply()` the attributes that the component already has count as defaults: the
  theme replaces them, except `class`, where its names are added to those of the component.
- An answer cannot set `style` or an event handler: `InvalidArgumentException` when it is created, or from
  `configure()`, and from `apply()`, which calls it, when a recipe sets one on its component.
- `null` values in an answer are dropped, so a theme cannot remove an attribute. Only the caller can.

Out of scope: rendering and encoding, which belong to `ui-awesome/html-helper` and `ui-awesome/html-core`, and the
classes of a CSS framework, which belong to the `theme-<framework>` packages.

## Verify the result

Execute focused examples against the inspected package. Assert a normal case, an application override and a case that
must fail; do not rely on disabled PHP assertions. Assert exception types rather than the exact `exception\Message`
wording. Preserve supported PHP versions and report missing tooling rather than changing constraints. Do not install
dependencies or modify unrelated files without an authorized task.
