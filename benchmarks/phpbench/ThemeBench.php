<?php

declare(strict_types=1);

namespace uiawesome\theme\benchmarks\phpbench;

use Closure;
use Generator;
use PhpBench\Attributes\{Assert, BeforeMethods, Iterations, ParamProviders, Revs, Warmup};
use uiawesome\theme\benchmarks\support\Corpus;

/**
 * Measures the wall time of every case of the shared corpus.
 *
 * The assertions compare a run with a stored baseline (`--ref`) and pass when there is none.
 *
 * {@see Corpus} for the cases, the path each one takes and the result each one must return.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Warmup(1)]
final class ThemeBench
{
    /**
     * @var (Closure(): mixed)|null Call that {@see prepare()} returned.
     */
    private Closure|null $call = null;
    /**
     * Number of calls in each revolution.
     */
    private int $times = 1;

    /**
     * Repeats the call of a case.
     */
    #[ParamProviders('provideCases')]
    #[Revs(20)]
    public function benchCase(): void
    {
        if ($this->call !== null) {
            Corpus::run($this->call, $this->times);
        }
    }

    /**
     * Builds the call outside the measured region and checks its result.
     *
     * @param array{case: string} $params Name of the case to build.
     */
    public function prepare(array $params): void
    {
        $this->call = Corpus::prepare($params['case']);
        $this->times = Corpus::times($params['case']);
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @return Generator<string, array{case: string}> Case names.
     */
    public function provideCases(): Generator
    {
        foreach (Corpus::caseNames() as $name) {
            yield $name => ['case' => $name];
        }
    }
}
