<?php

declare(strict_types=1);

namespace uiawesome\theme\benchmarks\tally;

use Closure;
use Tally\Attribute\{Before, DataProvider, Warmup};
use uiawesome\theme\benchmarks\support\Corpus;

/**
 * Counts the work of every case of the shared corpus.
 *
 * {@see Corpus} for the cases, the path each one takes and the result each one must return.
 */
#[Warmup(1)]
final class ThemeBench
{
    /**
     * @var (Closure(): mixed)|null Call that {@see prepare()} returned.
     */
    private Closure|null $call = null;

    /**
     * Repeats the call of a case.
     *
     * @param string $case Name of the case that {@see prepare()} built.
     *
     * @return mixed Result of the last call.
     */
    #[DataProvider('cases')]
    public function benchCase(string $case): mixed
    {
        return $this->call === null
            ? null
            : Corpus::run($this->call, Corpus::times($case));
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @return iterable<string, array{string}> Case names.
     */
    public static function cases(): iterable
    {
        foreach (Corpus::caseNames() as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Builds the call outside the counted region and checks its result.
     *
     * @param string $case Name of the case to build.
     */
    #[Before]
    public function prepare(string $case): void
    {
        $this->call = Corpus::prepare($case);
    }
}
