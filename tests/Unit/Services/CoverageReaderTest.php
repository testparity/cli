<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\CoverageReader;
use PHPUnit\Framework\TestCase;

class CoverageReaderTest extends TestCase
{
    // Specs: S003-FR-001, S003-FR-002, S003-FR-017, S010-FR-005

    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/parity-coverage-reader-'.bin2hex(random_bytes(4));
        mkdir($this->tempDir.'/src', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function test_reads_per_file_and_global_coverage_from_clover_xml(): void
    {
        file_put_contents($this->tempDir.'/src/Foo.php', '<?php echo "foo";');
        file_put_contents($this->tempDir.'/clover.xml', $this->cloverXml($this->tempDir.'/src/Foo.php'));

        $reader = new CoverageReader;

        $coverage = $reader->read($this->tempDir.'/clover.xml', $this->tempDir);

        expect($coverage[realpath($this->tempDir.'/src/Foo.php')])->toBe(50.0);
        expect($coverage['src/Foo.php'])->toBe(50.0);
        expect($reader->readGlobalCoverage($this->tempDir.'/clover.xml'))->toBe(50.0);
    }

    public function test_treats_files_with_no_statements_as_fully_covered(): void
    {
        file_put_contents($this->tempDir.'/src/Empty.php', '<?php');
        file_put_contents($this->tempDir.'/clover.xml', $this->cloverXml($this->tempDir.'/src/Empty.php', 0, 0));

        $coverage = (new CoverageReader)->read($this->tempDir.'/clover.xml', $this->tempDir);

        expect($coverage['src/Empty.php'])->toBe(100.0);
    }

    public function test_prefers_clover_path_attribute_when_name_is_only_a_basename(): void
    {
        file_put_contents($this->tempDir.'/src/sum.js', 'module.exports = { sum: (a, b) => a + b }');
        file_put_contents($this->tempDir.'/clover.xml', $this->cloverXmlWithPathAttribute('sum.js', $this->tempDir.'/src/sum.js'));

        $coverage = (new CoverageReader)->read($this->tempDir.'/clover.xml', $this->tempDir);

        expect($coverage[realpath($this->tempDir.'/src/sum.js')])->toBe(100.0);
        expect($coverage['src/sum.js'])->toBe(100.0);
    }

    public function test_reads_per_file_and_global_coverage_from_cobertura_xml(): void
    {
        file_put_contents($this->tempDir.'/src/Foo.ts', 'export const foo = 1');
        file_put_contents($this->tempDir.'/cobertura.xml', $this->coberturaXml($this->tempDir.'/src/Foo.ts'));

        $reader = new CoverageReader;

        $coverage = $reader->read($this->tempDir.'/cobertura.xml', $this->tempDir);

        expect($coverage[realpath($this->tempDir.'/src/Foo.ts')])->toBe(75.0);
        expect($coverage['src/Foo.ts'])->toBe(75.0);
        expect($reader->readGlobalCoverage($this->tempDir.'/cobertura.xml'))->toBe(80.0);
    }

    public function test_reads_cobertura_line_hits_when_class_line_rate_is_missing(): void
    {
        file_put_contents($this->tempDir.'/src/Bar.rs', 'pub fn bar() {}');
        file_put_contents($this->tempDir.'/cobertura.xml', $this->coberturaXmlWithoutClassRate($this->tempDir.'/src/Bar.rs'));

        $coverage = (new CoverageReader)->read($this->tempDir.'/cobertura.xml', $this->tempDir);

        expect($coverage['src/Bar.rs'])->toBe(66.67);
    }

    public function test_counts_istanbul_cond_lines_as_executable_and_skips_method_lines(): void
    {
        file_put_contents($this->tempDir.'/src/sum.ts', "export function sum() {}\n");
        $path = $this->tempDir.'/src/sum.ts';
        file_put_contents($this->tempDir.'/clover.xml', <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<coverage>
  <project>
    <file name="{$path}">
      <line num="1" count="1" type="cond" truecount="1" falsecount="0"/>
      <line num="2" count="1" type="stmt"/>
      <line num="3" count="0" type="stmt"/>
      <line num="4" count="0" type="cond" truecount="0" falsecount="0"/>
      <line num="5" count="1" type="method" name="sum"/>
    </file>
  </project>
</coverage>
XML);

        $result = (new CoverageReader)->readExecutableLines($this->tempDir.'/clover.xml', $this->tempDir);

        expect($result['totalExecutable']['src/sum.ts'])->toBe(4);
        expect($result['coveredLines']['src/sum.ts'])->toBe([1, 2]);
    }

    public function test_returns_empty_values_for_missing_or_invalid_clover_xml(): void
    {
        $reader = new CoverageReader;

        expect($reader->read($this->tempDir.'/missing.xml', $this->tempDir))->toBe([]);
        expect($reader->readGlobalCoverage($this->tempDir.'/missing.xml'))->toBeNull();

        file_put_contents($this->tempDir.'/invalid.xml', '<coverage>');

        expect($reader->read($this->tempDir.'/invalid.xml', $this->tempDir))->toBe([]);
        expect($reader->readGlobalCoverage($this->tempDir.'/invalid.xml'))->toBeNull();
    }

    public function test_strict_executable_evidence_rejects_malformed_clover_and_cobertura_files(): void
    {
        $path = $this->tempDir.'/strict.xml';
        $cases = [
            '<file name="src/Foo.php"><line num="2bad" count="1"/></file>',
            '<file name="src/Foo.php"><line num="2" count="1bad"/></file>',
            '<file name="src/Foo.php"><line count="1"/></file>',
            '<file name="src/Foo.php"><line num="2" count="1"/><line num="2" count="0"/></file>',
            '<class filename="src/Foo.php"><lines><line number="2bad" hits="1"/></lines></class>',
            '<class filename="src/Foo.php"><lines><line number="2" hits="1bad"/></lines></class>',
            '<class filename="src/Foo.php"><lines><line hits="1"/></lines></class>',
            '<class filename="src/Foo.php"><lines><line number="2" hits="1"/><line number="2" hits="0"/></lines></class>',
        ];
        foreach ($cases as $file) {
            file_put_contents($path, '<coverage>'.$file.'</coverage>');
            expect((new CoverageReader)->readExecutableLines($path, $this->tempDir, true)['executableLines'])->toBe([]);
        }
        foreach ([
            '<file name="src/Foo.php"><line num="2" count="1"/><line num="3" count="0"/></file>',
            '<class filename="src/Foo.php"><lines><line number="2" hits="1"/><line number="3" hits="0"/></lines></class>',
        ] as $file) {
            file_put_contents($path, '<coverage>'.$file.'</coverage>');
            $result = (new CoverageReader)->readExecutableLines($path, $this->tempDir, true);
            expect($result['executableLines']['src/Foo.php'])->toBe([2, 3]);
            expect($result['coveredLines']['src/Foo.php'])->toBe([2]);
        }
    }

    private function cloverXml(string $fileName, int $statements = 4, int $coveredStatements = 2): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<coverage>
  <project>
    <file name="{$fileName}">
      <metrics statements="{$statements}" coveredstatements="{$coveredStatements}"/>
    </file>
    <metrics files="1" statements="{$statements}" coveredstatements="{$coveredStatements}"/>
  </project>
</coverage>
XML;
    }

    private function cloverXmlWithPathAttribute(string $name, string $path): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<coverage>
  <project>
    <file name="{$name}" path="{$path}">
      <metrics statements="2" coveredstatements="2"/>
    </file>
    <metrics files="1" statements="2" coveredstatements="2"/>
  </project>
</coverage>
XML;
    }

    private function coberturaXml(string $fileName): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<coverage line-rate="0.8">
  <packages>
    <package name="src">
      <classes>
        <class name="Foo" filename="{$fileName}" line-rate="0.75">
          <lines>
            <line number="1" hits="1"/>
            <line number="2" hits="1"/>
            <line number="3" hits="1"/>
            <line number="4" hits="0"/>
          </lines>
        </class>
      </classes>
    </package>
  </packages>
</coverage>
XML;
    }

    private function coberturaXmlWithoutClassRate(string $fileName): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<coverage line-rate="0.66">
  <packages>
    <package name="src">
      <classes>
        <class name="Bar" filename="{$fileName}">
          <lines>
            <line number="1" hits="1"/>
            <line number="2" hits="0"/>
            <line number="3" hits="1"/>
          </lines>
        </class>
      </classes>
    </package>
  </packages>
</coverage>
XML;
    }

    private function removeDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = scandir($path);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $child = $path.'/'.$item;
            is_dir($child) ? $this->removeDirectory($child) : unlink($child);
        }

        rmdir($path);
    }

    public function test_combines_cobertura_classes_that_share_a_file(): void
    {
        $read = function (string $classes): array {
            $path = tempnam(sys_get_temp_dir(), 'cobertura');
            file_put_contents($path, "<coverage><packages><package><classes>{$classes}</classes></package></packages></coverage>");
            try {
                return (new CoverageReader)->read($path, '/project');
            } finally {
                unlink($path);
            }
        };

        expect($read('<class filename="src/Foo.cs" line-rate="0"><lines><line number="1" hits="0"/><line number="2" hits="0"/><line number="3" hits="0"/></lines></class>'
            .'<class filename="src/Foo.cs" line-rate="1"><lines><line number="3" hits="1"/><line number="9" hits="1"/></lines></class>')['src/Foo.cs'])->toBe(50.0);
        expect($read('<class filename="src/Foo.cs"><lines><line hits="1"/><line hits="0"/></lines></class>'
            .'<class filename="src/Foo.cs"><lines><line hits="0"/><line hits="0"/></lines></class>')['src/Foo.cs'])->toBe(25.0);
        expect($read('<class filename="src/Foo.cs" line-rate="0.25"/><class filename="src/Foo.cs" line-rate="1"/>')['src/Foo.cs'])->toBe(25.0);
    }
}
