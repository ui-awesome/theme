<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <img src="https://raw.githubusercontent.com/ui-awesome/.github/refs/heads/main/logo/ui_awesome.png" alt="UI Awesome" width="25%">
    </picture>
    <h1 align="center">Theme</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/ui-awesome/theme/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/theme/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/ui-awesome/theme" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/ui-awesome/theme.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/ui-awesome/theme/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fui-awesome%2Ftheme%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/ui-awesome/theme/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/theme/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>One immutable theme for components, templates and widgets</strong><br>
    <em>Ask it how a part looks and get HTML attributes back, for any CSS framework.</em>
</p>

## Features

<picture>
    <source media="(min-width: 768px)" srcset="https://raw.githubusercontent.com/ui-awesome/theme/main/docs/svgs/features.svg">
    <img src="https://raw.githubusercontent.com/ui-awesome/theme/main/docs/svgs/features-mobile.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Quick start

### Installation

```bash
composer require ui-awesome/theme:^0.1
```

The package requires PHP `8.4` or later. Its only runtime dependency is `ui-awesome/html-helper`.

### Usage

An order page has a card, a status badge, a table of lines, a success message and a coupon form. One theme styles all of
them. Each piece names its parts in an enum and asks the theme how a part looks; no piece mentions a CSS class.

```php
<?php

declare(strict_types=1);

use uiawesome\theme\Theme;

enum Part
{
    case BADGE;
    case CARD;
    case NUMBER;
    case TABLE;
    case TITLE;
}

$theme = Theme::of(
    Part::class,
    static fn(Part $part): string => match ($part) {
        Part::BADGE => 'badge text-bg-success',
        Part::CARD => 'card',
        Part::NUMBER => 'text-end',
        Part::TABLE => 'table align-middle',
        Part::TITLE => 'card-title h5',
    },
);

echo $theme->attributes(Part::BADGE, ['class' => 'ms-2', 'id' => 'state'])['class'];
// badge text-bg-success ms-2
```

`Theme::of()` asks for every case at once, so a `match` without an arm for a part fails when the theme is created and
not while a page renders. PHPStan reports it even earlier. `Theme::attributes()` returns a plain array: the answer of
the theme plus what the caller passes, and the caller wins.

The same `$theme` now works in every place that produces markup. The examples below continue from it.

#### In elements

Every element of [`ui-awesome/html`](https://github.com/ui-awesome/html) has `theme()`. The setters win over the theme,
before or after it: classes add up, and any other attribute replaces the answer.

```php
use uiawesome\html\flow\Div;
use uiawesome\html\heading\H2;
use uiawesome\html\phrasing\Span;

echo Div::tag()
    ->theme($theme, Part::CARD)
    ->class('mb-4')
    ->id('order')
    ->content(
        H2::tag()->theme($theme, Part::TITLE)->content('Order 1042'),
        Span::tag()->theme($theme, Part::BADGE)->content('Paid'),
    );
// <div class="card mb-4" id="order">
// <h2 class="card-title h5">
// Order 1042
// </h2><span class="badge text-bg-success">Paid</span>
// </div>
```

#### In components

A component of [`ui-awesome/html-core-component`](https://github.com/ui-awesome/html-core-component) brings its own part
enums. Answer for them with `with()`, or install a theme package that already does. One call themes the component and
everything nested in it.

```php
use uiawesome\html\core\component\Alert;
use uiawesome\html\core\component\part\{AlertPart, AlertVariant};

$theme = $theme
    ->with(AlertPart::ROOT, 'alert')
    ->with(AlertVariant::SUCCESS, 'alert-success');

echo Alert::tag()->theme($theme, AlertVariant::SUCCESS)->content('Payment received.');
// <div class="alert alert-success" role="alert">
// Payment received.
// </div>
```

The `role` belongs to the component, so no theme can remove it.

#### In form fields

A field of [`ui-awesome/html-field`](https://github.com/ui-awesome/html-field) renders the data of a
[`ui-awesome/model`](https://github.com/ui-awesome/model) form. Theme one prototype and reuse it for every field.

```php
use uiawesome\html\field\{Field, FieldPart};
use uiawesome\model\form\FormFactory;

final readonly class Coupon
{
    public function __construct(public string $code) {}
}

$field = Field::tag()->theme(
    $theme
        ->with(FieldPart::WRAPPER, 'mb-3')
        ->with(FieldPart::LABEL, 'form-label')
        ->with(FieldPart::CONTROL, 'form-control'),
);
$form = new FormFactory()->create(Coupon::class)->submit(['Coupon' => ['code' => 'WELCOME10']]);

echo $field->field($form->field('code'));
// <div class="mb-3">
// <label class="form-label" for="coupon-code">Code</label>
// <input class="form-control" id="coupon-code" name="Coupon[code]" type="text" value="WELCOME10" required>
// </div>
```

#### In bulk markup

A table of thousands of cells should not create an object for each one. The functions of
[`ui-awesome/html-core`](https://github.com/ui-awesome/html-core) take the attributes array. Ask the theme once for each
column, not once for each cell.

```php
use uiawesome\html\core\Html;
use uiawesome\html\core\interop\Table;

$number = $theme->attributes(Part::NUMBER);
$rows = [];

foreach (['Tea' => '4.50', 'Coffee & milk' => '3.20'] as $product => $price) {
    // Text is encoded by default; markup built by other calls is passed with encode: false.
    $rows[] = Html::element(
        Table::TR,
        Html::inline(Table::TD, $product) . Html::inline(Table::TD, $price, $number),
        encode: false,
    );
}

echo Html::element(
    Table::TABLE,
    implode("\n", $rows),
    $theme->attributes(Part::TABLE, ['id' => 'lines']),
    encode: false,
);
// <table class="table align-middle" id="lines">
// <tr>
// <td>Tea</td><td class="text-end">4.50</td>
// </tr>
// <tr>
// <td>Coffee &amp; milk</td><td class="text-end">3.20</td>
// </tr>
// </table>
```

#### In the views of a framework

`Theme::attributes()` returns the array that the HTML helper of any framework accepts, so a view needs nothing else from
UI Awesome. In a Yii view:

```php
use yii\helpers\Html;

echo Html::tag('span', 'Paid', $theme->attributes(Part::BADGE, ['class' => 'ms-2']));
// <span class="badge text-bg-success ms-2">Paid</span>
```

Where a widget of the framework takes a class name and not an array, `Theme::classes()` returns the names of one or more
parts as a string. It skips a `null` part, so a part that depends on a condition needs no filter:

```php
echo Html::tag('td', $value, ['class' => $theme->classes(Part::CARD, $numeric ? Part::NUMBER : null)]);
```

#### In your own widget

A widget names its parts, receives the theme and asks. It needs only this package. The
[examples guide](https://github.com/ui-awesome/theme/blob/main/docs/examples.md) has a complete widget, a component with
a recipe and the overrides of an application.

### Answers

The answer for a part is one of these:

| Answer   | Example                                         | Use it when                                                           |
| -------- | ----------------------------------------------- | --------------------------------------------------------------------- |
| `string` | `'table table-striped'`                         | The part needs CSS classes only.                                      |
| `array`  | `['class' => 'btn-group', 'role' => 'group']`   | The part needs other attributes too.                                  |
| `Recipe` | `new Recipe(Alert::class, 'alert', $configure)` | A component also needs a nested icon, a wrapper or a class inside it. |
| `null`   | `null`                                          | This theme does not know the part and leaves it to another theme.     |

`Theme::attributes()` answers for every part, also for one with a recipe, because a recipe always states the attributes
of its part first. A template and a component can therefore share one theme.

The caller wins. Its classes are added to those of the theme, any other attribute replaces the one of the theme, and
`null` removes it.

### Themes from several packages

Each package names its own parts. Join their themes, replace single parts for the application, and require an answer for
every part in use:

```php
$theme = Theme::compose(ShopTheme::create(), GridTheme::create())
    ->with(Part::TABLE, 'table table-sm')
    ->require(Part::class, GridPart::class);
```

The result is immutable. Create it once and share it, also between the requests of a long-running worker.

### Color modes

A theme cannot answer with the `style` attribute or with event handlers, so its markup works under a strict content
security policy. Values that depend on the color mode belong in a stylesheet, as custom properties scoped to a class
that the theme answers. The
[configuration guide](https://github.com/ui-awesome/theme/blob/main/docs/configuration.md#color-modes) shows the
pattern.

### Theme packages

`ui-awesome/theme` is the mechanism and knows no CSS framework. Packages named `theme-<framework>`, such as
`ui-awesome/theme-bootstrap`, are the content: they answer with the classes of one framework.

## Benchmark

[![Tally](https://img.shields.io/github/actions/workflow/status/ui-awesome/theme/benchmark.yml?style=for-the-badge&label=Tally&logo=github)](https://github.com/ui-awesome/theme/actions/workflows/benchmark.yml)
[![PHPBench](https://img.shields.io/github/actions/workflow/status/ui-awesome/theme/benchmark.yml?style=for-the-badge&label=PHPBench&logo=github)](https://github.com/ui-awesome/theme/actions/workflows/benchmark.yml)

Version `0.1.0`, measured alone. It ran on one Ryzen 5 5600X with PHP `8.6.0`, OPcache enabled and JIT disabled. Time is
the PHPBench mode of ten iterations; instructions are counted by Tally under Valgrind and do not depend on the load of
the machine.

| Workload                                            | Time (µs) | Instructions |   Memory |
| --------------------------------------------------- | --------: | -----------: | -------: |
| Table of 400 cells, theme asked for every cell      |     359.9 |      3.836 M | 20.6 KiB |
| The same table, theme asked once for each column    |      98.7 |      1.246 M | 20.9 KiB |
| 100 components themed with two parts                |     249.5 |      2.319 M |  2.2 KiB |
| 100 components themed with a recipe                 |     162.0 |      1.487 M |  1.1 KiB |
| 100 lookups of one part                             |      15.8 |      193.5 K |  0.4 KiB |
| 100 lookups of one part with a class of the caller  |     103.8 |      1.023 M |  2.1 KiB |
| 100 lookups of three parts with an ID of the caller |     163.8 |      1.691 M |  2.3 KiB |
| 100 themes built for 12 parts, one lookup each      |   1,159.0 |     10.860 M | 12.1 KiB |

Each row is one batch of calls, and the time is for the whole batch. There is no comparison, because `0.1.0` is the
first release. See the [methodology and results](https://github.com/ui-awesome/theme/blob/main/docs/benchmark.md) for
all 12 cases and what the numbers do not show.

## Documentation

Practical guides for theming with this package and for its development checks.

- 📚 [Installation guide](https://github.com/ui-awesome/theme/blob/main/docs/installation.md)
- ⚙️ [Configuration guide](https://github.com/ui-awesome/theme/blob/main/docs/configuration.md)
- 💡 [Usage examples](https://github.com/ui-awesome/theme/blob/main/docs/examples.md)
- 🧪 [Testing guide](https://github.com/ui-awesome/theme/blob/main/docs/testing.md)
- 📊 [Benchmark](https://github.com/ui-awesome/theme/blob/main/docs/benchmark.md)

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://github.com/yii2-framework/docs/blob/main/src/content/docs/project/ai-agents.md) covers skill
installation, client setup and verification.

- 🤖 [`ui-awesome-theme` skill](https://github.com/ui-awesome/theme/blob/main/docs/agents.md): naming the parts of a
  widget, writing and composing themes, and recipes for components.

See the [repository guides](#documentation), the [skill source](skills/ui-awesome-theme/SKILL.md), the source PHPDoc and
the [changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.4-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.4/en.php)
[![Latest Stable Version](https://img.shields.io/packagist/v/ui-awesome/theme.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/ui-awesome/theme)
[![Total Downloads](https://img.shields.io/packagist/dt/ui-awesome/theme.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/ui-awesome/theme)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/ui-awesome/theme/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/ui-awesome/theme/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/ui-awesome/theme/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F1517248800%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/1517248800?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/ui-awesome/theme/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/ui-awesome/theme)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/ui-awesome/theme/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/ui-awesome/theme/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
