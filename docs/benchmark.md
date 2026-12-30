# Benchmark

On 30 December 2026 we measured version `0.1.0` of the theme package on one desktop. It is the first release, so there
is no previous version to compare it with. The results describe these inputs on this machine. They are not a comparison
with other libraries.

## Results

All 12 cases of the suite ran and returned their exact expected result. The two table cases show how much the way of
asking matters: the same 400 cells take 3.836 M instructions when the page asks the theme for every cell, and 1.246 M
when it asks once for each column. A theme is built once, so `build-of` is a cost of the application start and not of
each lookup.

Instructions are counted by [Tally](https://github.com/phpstan/tally) under Valgrind. The same code gives the same count
in every run. Time is the mode of ten iterations in [PHPBench](https://github.com/phpbench/phpbench), in
**microseconds** for the whole batch. Its relative standard deviation was between 0.5% and 4.1% in this run. Memory is
the peak heap that Tally reports.

| Case                        | Inputs | Time (µs) | Instructions |   Memory |
| --------------------------- | -----: | --------: | -----------: | -------: |
| `apply-attributes`          |    100 |     249.5 |      2.319 M |  2.2 KiB |
| `apply-recipe`              |    100 |     162.0 |      1.487 M |  1.1 KiB |
| `attributes-list`           |    100 |     163.8 |      1.691 M |  2.3 KiB |
| `attributes-part`           |    100 |      15.8 |      193.5 K |  0.4 KiB |
| `attributes-part-and-class` |    100 |     103.8 |      1.023 M |  2.1 KiB |
| `attributes-part-and-data`  |    100 |     156.9 |      1.521 M |  2.2 KiB |
| `build-compose`             |    100 |      68.1 |      803.6 K |  2.2 KiB |
| `build-of`                  |    100 |   1,159.0 |     10.860 M | 12.1 KiB |
| `build-require`             |    100 |      46.6 |      643.6 K |  0.6 KiB |
| `build-with`                |    100 |     153.9 |      1.436 M |  2.7 KiB |
| `table-per-cell`            |    400 |     359.9 |      3.836 M | 20.6 KiB |
| `table-per-column`          |    400 |      98.7 |      1.246 M | 20.9 KiB |

On every pull request the `tally` job compares these cases with the base commit and fails when one executes more than 2%
more instructions.

## What the cases do

Every case is a batch of calls to the public API with fixed values, without randomness or the clock. The "Inputs" column
is the number of inputs in the batch: lookups, components or themes, and cells for the two tables. One input can make
several calls. The theme has 12 parts, each with a class list, and a recipe for a menu.

- `table-per-cell` and `table-per-column` render 50 rows and 8 columns with escaped content.
- `attributes-part` looks up one part. `attributes-list` looks up three parts, and `attributes-part-and-class` and
  `attributes-part-and-data` add attributes of the caller.
- `apply-attributes` and `apply-recipe` theme a component and render it.
- `build-of`, `build-compose` and `build-with` build, join and change a theme, and look up one part of the result.
  `build-require` checks that the theme answers for every part.

The [testing guide](testing.md#benchmarks-tally-and-phpbench) describes the suite and how to run it.

## Software

| Component   | Version                                                            |
| ----------- | ------------------------------------------------------------------ |
| PHP         | `8.6.0` (CLI, NTS), OPcache enabled in shared memory, JIT disabled |
| HTML helper | `0.9.0`                                                            |
| Tally       | `1.0.2`                                                            |
| PHPBench    | `1.7.1`                                                            |
| Kernel      | Linux `7.3`                                                        |
| CPU         | AMD Ryzen 5 5600X, 6 cores                                         |

Both tools use the configuration of the repository (`tally.php`, `phpbench.json`).

## How the version was measured

The numbers come from the working tree of the release. The suite checks the result of every case before it measures.

```bash
vendor/bin/tally run
vendor/bin/phpbench run --report=aggregate --iterations=10
```

The benchmark class declares five iterations; we ran ten, each with 20 revolutions after one warm-up. Tally ran once:
its counts do not vary between runs.

## Measurement limits

- One machine and one PHP version. Instruction counts and times depend on the PHP build and the machine, so other
  systems give other absolute numbers.
- The theme is measured alone, with the part of `ui-awesome/html-helper` that it calls. A real page also runs a
  framework, components and I/O.
- JIT was disabled, as in the CI jobs. With JIT enabled the numbers would differ.
- Instruction counts do not see cache misses or branch prediction. Tally's cycle estimate does in part, and it is in the
  job summary of every pull request, not in this table.

[Back to documentation](../README.md#documentation)
