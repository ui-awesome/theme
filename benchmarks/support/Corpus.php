<?php

declare(strict_types=1);

namespace uiawesome\theme\benchmarks\support;

use Closure;
use InvalidArgumentException;
use uiawesome\html\helper\{Attributes, Encode};
use uiawesome\theme\{Recipe, Theme};
use UnexpectedValueException;

use function array_keys;

/**
 * Deterministic work shared by the Tally and PHPBench suites.
 *
 * Every case calls the public API of the package with fixed values, without randomness or the clock, so each run
 * measures the same work. The `attributes-*` cases isolate the lookup paths, the `table-*` cases render a table of 50 rows
 * and 8 columns that asks the theme for every cell or once for each column, the `apply-*` cases theme a component, and
 * the others build, join, check and change a theme.
 *
 * {@see prepare()} checks once per case, outside the measured region, that a call returns its exact expected result.
 */
final class Corpus
{
    /**
     * Number of columns of the table.
     */
    private const int COLUMNS = 8;
    /**
     * First column with text aligned to the end.
     */
    private const int FIRST_END_COLUMN = 6;
    /**
     * Number of rows of the table.
     */
    private const int ROWS = 50;
    /**
     * @var array<string, int> Number of calls that make each case large enough to measure, keyed by its name.
     *
     * The names are listed here, apart from the calls, so that listing the cases loads no class of the package: a
     * runner lists them also on a commit that does not have the class yet.
     */
    private const array TIMES = [
        'apply-attributes' => 100,
        'apply-recipe' => 100,
        'attributes-list' => 100,
        'attributes-part' => 100,
        'attributes-part-and-class' => 100,
        'attributes-part-and-data' => 100,
        'build-compose' => 100,
        'build-of' => 100,
        'build-require' => 100,
        'build-with' => 100,
        'table-per-cell' => 1,
        'table-per-column' => 1,
    ];

    /**
     * Returns the names of the cases.
     *
     * @return list<string> Case names.
     */
    public static function caseNames(): array
    {
        return array_keys(self::TIMES);
    }

    /**
     * Creates the pack that answers for every part.
     *
     * @return Theme Theme with a class list for each part, and a recipe for the menu.
     */
    public static function pack(): Theme
    {
        return Theme::of(
            Part::class,
            static fn(Part $part): Recipe|string => $part === Part::MENU
                ? new Recipe(
                    Menu::class,
                    'menu dropdown',
                    static fn(Menu $menu): Menu => $menu->toggleClass('btn dropdown-toggle'),
                )
                : "ui-{$part->value} text",
        );
    }

    /**
     * Returns the call that a case repeats, after checking that it returns its expected result.
     *
     * @param string $case Case name from {@see caseNames()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     * @throws UnexpectedValueException if the call returns another result.
     *
     * @return Closure Call to measure.
     *
     * @phpstan-return Closure(): mixed
     */
    public static function prepare(string $case): Closure
    {
        [$call, $expected] = self::cases()[$case] ?? throw new InvalidArgumentException(
            "Unknown case '{$case}'.",
        );

        return $call() === $expected
            ? $call
            : throw new UnexpectedValueException(
                "Case '{$case}' returned an unexpected result.",
            );
    }

    /**
     * Repeats the call of a case.
     *
     * @param Closure $call Call from {@see prepare()}.
     * @param int $times Number of calls.
     *
     * @return mixed Result of the last call.
     *
     * @phpstan-param Closure(): mixed $call
     */
    public static function run(Closure $call, int $times): mixed
    {
        $result = null;

        for ($i = 0; $i < $times; $i++) {
            $result = $call();
        }

        return $result;
    }

    /**
     * Returns how many calls make a case large enough to measure.
     *
     * @param string $case Case name from {@see caseNames()}.
     *
     * @return int Number of calls.
     */
    public static function times(string $case): int
    {
        return self::TIMES[$case] ?? throw new InvalidArgumentException(
            "Unknown case '{$case}'.",
        );
    }

    /**
     * Builds the calls, with the result that each one must return.
     *
     * @phpstan-return array<string, array{Closure(): mixed, mixed}>
     */
    private static function cases(): array
    {
        $theme = self::pack();
        $application = Theme::of(
            Part::class,
            static fn(Part $part): string|null => $part === Part::TABLE ? 'application' : null,
        );
        $list = [Part::TABLE, Part::TABLE_HOVER, Part::TABLE_STRIPED];

        return [
            'apply-attributes' => [
                static fn(): string => (string) $theme->apply(new Menu(), Part::TOOLBAR, Part::SUMMARY),
                '<details class="ui-toolbar text ui-summary"><summary class="">Export</summary></details>',
            ],
            'apply-recipe' => [
                static fn(): string => (string) $theme->apply(new Menu(), Part::MENU),
                '<details class="menu dropdown"><summary class="btn dropdown-toggle">Export</summary></details>',
            ],
            'attributes-list' => [
                static fn(): array => $theme->attributes($list, ['id' => 'users']),
                ['class' => 'ui-table text ui-table-hover ui-table-striped', 'id' => 'users'],
            ],
            'attributes-part' => [
                static fn(): array => $theme->attributes(Part::TABLE),
                ['class' => 'ui-table text'],
            ],
            'attributes-part-and-class' => [
                static fn(): array => $theme->attributes(Part::TABLE, ['class' => 'users']),
                ['class' => 'ui-table text users'],
            ],
            'attributes-part-and-data' => [
                static fn(): array => $theme->attributes(Part::TABLE, ['data' => ['page' => 2], 'id' => 'users']),
                ['class' => 'ui-table text', 'data-page' => 2, 'id' => 'users'],
            ],
            'build-compose' => [
                static fn(): array => Theme::compose($theme, $application)->attributes(Part::TABLE),
                ['class' => 'application'],
            ],
            'build-of' => [
                static fn(): array => self::pack()->attributes(Part::PAGER),
                ['class' => 'ui-pager text'],
            ],
            'build-require' => [
                static fn(): Theme => $theme->require(Part::class),
                $theme,
            ],
            'build-with' => [
                static fn(): array => $theme->with(Part::PAGER, ['class' => 'own', 'role' => 'list'])
                    ->attributes(Part::PAGER),
                ['class' => 'own', 'role' => 'list'],
            ],
            'table-per-cell' => [
                static fn(): string => self::tablePerCell($theme),
                self::expectedTable(),
            ],
            'table-per-column' => [
                static fn(): string => self::tablePerColumn($theme),
                self::expectedTable(),
            ],
        ];
    }

    /**
     * Builds the markup that both ways to render the table must return.
     */
    private static function expectedTable(): string
    {
        $rows = '';

        for ($row = 0; $row < self::ROWS; $row++) {
            $rows .= '<tr>';

            for ($column = 0; $column < self::COLUMNS; $column++) {
                $align = $column < self::FIRST_END_COLUMN ? 'start' : 'end';
                $rows .= "<td class=\"ui-cell-{$align} text\">r{$row} &lt;c{$column}&gt;</td>";
            }

            $rows .= '</tr>';
        }

        return $rows;
    }

    /**
     * Returns the part of the cells of a column.
     */
    private static function part(int $column): Part
    {
        return $column < self::FIRST_END_COLUMN ? Part::CELL_START : Part::CELL_END;
    }

    /**
     * Renders the table, asking the theme for every cell.
     */
    private static function tablePerCell(Theme $theme): string
    {
        $rows = '';

        for ($row = 0; $row < self::ROWS; $row++) {
            $rows .= '<tr>';

            for ($column = 0; $column < self::COLUMNS; $column++) {
                $attributes = Attributes::render($theme->attributes(self::part($column)));
                $rows .= "<td{$attributes}>" . Encode::content("r{$row} <c{$column}>") . '</td>';
            }

            $rows .= '</tr>';
        }

        return $rows;
    }

    /**
     * Renders the table, asking the theme once for each column.
     */
    private static function tablePerColumn(Theme $theme): string
    {
        $attributes = [];
        $rows = '';

        for ($column = 0; $column < self::COLUMNS; $column++) {
            $attributes[] = Attributes::render($theme->attributes(self::part($column)));
        }

        for ($row = 0; $row < self::ROWS; $row++) {
            $rows .= '<tr>';

            foreach ($attributes as $column => $rendered) {
                $rows .= "<td{$rendered}>" . Encode::content("r{$row} <c{$column}>") . '</td>';
            }

            $rows .= '</tr>';
        }

        return $rows;
    }
}
