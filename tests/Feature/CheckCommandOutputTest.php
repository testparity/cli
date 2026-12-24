<?php

// Specs: S001-FR-004, S001-FR-005, S002-FR-010, S008-FR-009, S008-FR-013, S008-FR-022, S010-FR-005

use Symfony\Component\Process\Process;

/** @return array{0: int, 1: string, 2: string} exit code, stdout, stderr */
function runParityBinary(string $root, array $arguments): array
{
    $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/parity', ...$arguments], $root);
    $process->run();

    return [$process->getExitCode(), $process->getOutput(), $process->getErrorOutput()];
}

function writeAttributedProject(string $root, string $config): void
{
    foreach (['src/Admin', 'tests/Admin'] as $directory) {
        mkdir($root.'/'.$directory, 0777, true);
    }
    foreach (['src/User.php', 'src/Admin/User.php', 'tests/UserTest.php', 'tests/Admin/UserTest.php'] as $file) {
        file_put_contents($root.'/'.$file, "<?php\n");
    }
    file_put_contents($root.'/parity-coverage.json', json_encode(['files' => [
        ['path' => 'src/User.php', 'lines' => [
            ['line' => 1, 'coveredBy' => ['Tests\UserTest::test_it']],
            ['line' => 2, 'coveredBy' => ['Tests\Admin\UserTest::test_it']],
        ]],
        ['path' => 'src/Admin/User.php', 'lines' => [['line' => 1, 'coveredBy' => ['Tests\Admin\UserTest::test_it']]]],
    ]]));
    file_put_contents($root.'/parity.yaml', "settings: {namespace_roots: {src: App, tests: Tests}}\ncoverage_xml: parity-coverage.json\n".$config);
}

beforeEach(function () {
    $this->root = createTemporaryParityProject('check-output');
});

afterEach(function () {
    removeTemporaryParityProject($this->root);
});

it('does not credit a same-named test from another namespace', function () {
    writeAttributedProject($this->root, "structure:\n  - {name: App, paths: {source: src, test: tests}, rules: [matched-coverage]}\n");

    [$status, $stdout] = runParityBinary($this->root, ['check', '--format=json']);
    $files = array_column(json_decode($stdout, true)['structures'][0]['files'], null, 'source');

    expect($status)->toBe(0);
    expect($files['src/User.php']['rules']['matched-coverage']['value'])->toBe('50%');
    expect($files['src/User.php']['rules']['coverage-attribution']['value'])->toBe('2|1');
    expect($files['src/Admin/User.php']['rules']['matched-coverage']['value'])->toBe('100%');
});

it('accepts numeric test names', function () {
    writeAttributedProject($this->root, "structure:\n  - {name: App, paths: {source: src, test: tests}, rules: [matched-coverage]}\n");
    mkdir($this->root.'/per-test');
    file_put_contents($this->root.'/per-test/index.json', json_encode(['version' => 1, 'kind' => 'parity-per-test-coverage', 'reports' => [['test' => '123', 'path' => 'reports/a.json']]]));
    mkdir($this->root.'/per-test/reports');
    file_put_contents($this->root.'/per-test/reports/a.json', json_encode(['version' => 1, 'test' => '123', 'files' => [['path' => 'src/User.php', 'coveragePercent' => 100, 'totalExecutableLines' => 1, 'lines' => [['line' => 1, 'coveredBy' => ['123']]]]]]));
    file_put_contents($this->root.'/parity.yaml', str_replace('parity-coverage.json', 'per-test', file_get_contents($this->root.'/parity.yaml')));

    [$status, $stdout, $stderr] = runParityBinary($this->root, ['check', '--format=json']);

    expect($stderr)->not->toContain('TypeError');
    expect($stdout)->toBeJson();
    expect($status)->toBe(0);
});

it('lists covering tests in the table when asked', function (array $options, string $rule, bool $listed) {
    writeAttributedProject($this->root, "structure:\n  - {name: App, paths: {source: src, test: tests}, rules: [{$rule}]}\n");

    [, $stdout] = runParityBinary($this->root, ['check', ...$options]);

    expect(str_contains($stdout, 'Tests\UserTest::test_it'))->toBe($listed);
})->with([
    'default' => [[], 'test-exists', false],
    'option' => [['--show-tests'], 'test-exists', true],
    'rule parameter' => [[], '{coverage-attribution: {show_names: true}}', true],
]);

it('keeps stdout a single JSON document', function (string $structure, int $structures, string $notice) {
    writeAttributedProject($this->root, $structure);

    [$status, $stdout, $stderr] = runParityBinary($this->root, ['check', '--format=json']);
    $report = json_decode($stdout, true, flags: JSON_THROW_ON_ERROR);

    expect($status)->toBe(0);
    expect($report['structures'])->toHaveCount($structures);
    expect($stderr)->toContain($notice);
})->with([
    'missing source' => ["structure:\n  - {name: Gone, paths: {source: gone, test: tests}}\n", 1, 'Source path does not exist: gone'],
    'no structures' => ['', 0, 'No structure entries in parity.yaml.'],
]);

it('enforces global coverage without structures', function () {
    writeAttributedProject($this->root, "min_coverage_global: 100\n");
    $report = json_decode(file_get_contents($this->root.'/parity-coverage.json'), true);
    file_put_contents($this->root.'/parity-coverage.json', json_encode($report + ['globalPercent' => 10]));

    [$status, $stdout] = runParityBinary($this->root, ['check', '--format=json']);

    expect($status)->toBe(1);
    expect(json_decode($stdout, true)['passed'])->toBeFalse();
});

it('rejects unknown formats', function (string $command) {
    writeAttributedProject($this->root, '');

    [$status, $stdout] = runParityBinary($this->root, [$command, '--format=jsno']);

    expect($status)->toBe(1);
    expect($stdout)->toContain('Unknown --format value. Available: table, json, github.');
})->with(['check', 'test']);

it('explains a config that is not a mapping', function (string $command) {
    file_put_contents($this->root.'/parity.yaml', "just text\n");

    [$status, $stdout] = runParityBinary($this->root, [$command]);

    expect($status)->toBe(1);
    expect($stdout)->toContain('expected a YAML mapping');
})->with(['check', 'test']);

it('checks reports written to an absolute output path', function () {
    writeAttributedProject($this->root, <<<'YAML'
test:
  command: "cp parity-coverage.json {coverage}"
  coverage: ".parity/tmp/{slug}.json"
structure:
  - {name: App, paths: {source: src, test: tests}, rules: [matched-coverage: {min: 1}]}
YAML);
    // Without a fallback, only the generated reports can satisfy the check.
    file_put_contents($this->root.'/parity.yaml', str_replace('coverage_xml: parity-coverage.json', 'coverage_xml: missing.json', file_get_contents($this->root.'/parity.yaml')));

    $output = $this->root.'-reports';
    try {
        [$status, $stdout] = runParityBinary($this->root, ['test', '--format=json', '--output='.$output]);
        expect(is_file($output.'/index.json'))->toBeTrue();
    } finally {
        removeTemporaryParityProject($output);
    }

    expect($stdout)->toBeJson();
    expect($status)->toBe(0);
});
