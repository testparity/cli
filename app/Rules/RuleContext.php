<?php

declare(strict_types=1);

namespace App\Rules;

/**
 * Specs: S002
 *
 * Immutable context passed to every rule during evaluation.
 * Carries all the data a rule might need about a single source file.
 */
class RuleContext
{
    public function __construct(
        public readonly string $sourceAbsolutePath,
        public readonly string $sourceRelativePath,
        public readonly string $expectedSourceFqcn,
        public readonly ?string $testAbsolutePath,
        public readonly ?string $testRelativePath,
        public readonly bool $testExists,
        public readonly ?string $testContent,
        public readonly float $coveragePercent,
        public readonly ?float $matchedCoveragePercent,
        public readonly array $coveringTests,
        public readonly string $projectRoot,
        /** Expected test class name (e.g. "FooServiceTest") for matching */
        public readonly string $expectedTestClassName = '',
        /** Per-line coverage data: [lineNum => [testName, ...]] from any attribution-capable format */
        public readonly array $lineCoverage = [],
        /** Total executable lines for the source file */
        public readonly int $totalExecutableLines = 0,
        /** Qualified identifier of the expected test, set only when the coverage report names that exact test */
        public readonly string $expectedTestIdentifier = '',
    ) {}

    /**
     * Whether a covering test name belongs to the expected test file.
     *
     * Names are matched on identifier boundaries, so SuperFooTest is never mistaken for FooTest.
     */
    public function isExpectedTest(string $testName): bool
    {
        if ($this->expectedTestClassName === '') {
            return false;
        }

        $class = explode('::', $testName, 2)[0];
        if (str_starts_with($class, 'P\\')) {
            $class = substr($class, 2);
        }
        if ($this->expectedTestIdentifier !== '' && $class !== $this->expectedTestClassName) {
            return strcasecmp($class, $this->expectedTestIdentifier) === 0;
        }

        // Method descriptions and data set names are free text and may mention other tests.
        $member = explode('::', $testName, 2)[1] ?? '';
        $identifier = match (true) {
            str_contains($class, '\\') => $class,
            $member !== '' => $class.'::'.preg_split('/[\s#]/', $member, 2)[0],
            default => $testName,
        };

        return preg_match('/(?<![\w-])'.preg_quote($this->expectedTestClassName, '/').'(?![\w-])/', $identifier) === 1;
    }
}
