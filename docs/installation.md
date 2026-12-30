# Installation

Theme is framework-independent and requires PHP 8.4 or newer.

```bash
composer require ui-awesome/theme:^0.1
```

Its only runtime dependency is `ui-awesome/html-helper`, which merges CSS classes and stores attributes. No
configuration file, service or build step is required.

Load the application's Composer autoloader and create a theme.

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use uiawesome\theme\Theme;

enum Part
{
    case TOOLBAR;
}

$theme = Theme::of(Part::class, static fn(Part $part): string => 'd-flex gap-2');

echo $theme->attributes(Part::TOOLBAR)['class'];
// d-flex gap-2
```

Consult [configuration](configuration.md), [usage examples](examples.md) and [testing](testing.md) for the next steps.

[Back to documentation](../README.md#documentation)
