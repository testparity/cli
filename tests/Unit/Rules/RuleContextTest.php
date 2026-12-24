<?php

declare(strict_types=1);

namespace Tests\Unit\Rules;

use App\Rules\RuleContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RuleContextTest extends TestCase
{
    public function test_stores_rule_evaluation_inputs_as_readonly_values(): void
    {
        $context = new RuleContext(
            sourceAbsolutePath: '/project/app/Foo.php',
            sourceRelativePath: 'app/Foo.php',
            expectedSourceFqcn: 'App\\Foo',
            testAbsolutePath: '/project/tests/FooTest.php',
            testRelativePath: 'tests/FooTest.php',
            testExists: true,
            testContent: '<?php class FooTest {}',
            coveragePercent: 88.5,
            matchedCoveragePercent: 77.5,
            coveringTests: ['Tests\\FooTest::test_it_works'],
            projectRoot: '/project',
            expectedTestClassName: 'FooTest',
            lineCoverage: [10 => ['Tests\\FooTest::test_it_works']],
            totalExecutableLines: 1,
        );

        expect($context->sourceRelativePath)->toBe('app/Foo.php');
        expect($context->expectedSourceFqcn)->toBe('App\\Foo');
        expect($context->testExists)->toBeTrue();
        expect($context->coveragePercent)->toBe(88.5);
        expect($context->matchedCoveragePercent)->toBe(77.5);
        expect($context->lineCoverage[10])->toBe(['Tests\\FooTest::test_it_works']);
    }

    #[DataProvider('identifierProvider')]
    public function test_matches_whole_test_identifiers(string $expected, string $testName, bool $matches, string $identifier = ''): void
    {
        $context = new RuleContext(
            sourceAbsolutePath: '/project/app/Foo.php',
            sourceRelativePath: 'app/Foo.php',
            expectedSourceFqcn: 'App\\Foo',
            testAbsolutePath: null,
            testRelativePath: null,
            testExists: true,
            testContent: null,
            coveragePercent: 0.0,
            matchedCoveragePercent: null,
            coveringTests: [],
            projectRoot: '/project',
            expectedTestClassName: $expected,
            expectedTestIdentifier: $identifier,
        );

        expect($context->isExpectedTest($testName))->toBe($matches);
    }

    public static function identifierProvider(): array
    {
        return [
            'qualified' => ['FooTest', 'Tests\Unit\FooTest::test_it', true],
            'unqualified' => ['FooTest', 'FooTest::test_it', true],
            'pest' => ['FooTest', 'P\Tests\Unit\FooTest::__pest_evaluable_it', true],
            'dotted' => ['sum.test', 'Tests.sum.test', true],
            'path' => ['sum.test', 'tests/sum.test.ts > adds', true],
            'rust' => ['lib_test', 'crate::lib_test::adds', true],
            'longer prefix' => ['FooTest', 'Tests\Unit\SuperFooTest::test_it', false],
            'longer suffix' => ['FooTest', 'Tests\Unit\FooTestHelper::test_it', false],
            'hyphenated prefix' => ['sum.test', 'Tests.check-sum.test', false],
            'mentioned in data set' => ['FooTest', 'Tests\BarTest::test_it#FooTest', false],
            'mentioned in unqualified data set' => ['FooTest', 'BarTest::test_it#FooTest', false],
            'mentioned in described data set' => ['FooTest', 'Tests\BarTest::test_it with data set "FooTest"', false],
            'mentioned in description' => ['FooTest', 'Tests\BarTest::covers FooTest helper', false],
            'own data set' => ['FooTest', 'Tests\FooTest::test_it#BarTest', true],
            'no expected test' => ['', 'Tests\FooTest::test_it', false],
            'exact identifier' => ['FooTest', 'P\Tests\FooTest::test_it', true, 'Tests\FooTest'],
            'other namespace' => ['FooTest', 'Tests\Admin\FooTest::test_it', false, 'Tests\FooTest'],
            'short name beside exact identifier' => ['FooTest', 'FooTest::test_it', true, 'Tests\FooTest'],
        ];
    }
}
