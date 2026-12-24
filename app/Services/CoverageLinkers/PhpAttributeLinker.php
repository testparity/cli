<?php

declare(strict_types=1);

namespace App\Services\CoverageLinkers;

/**
 * Specs: S004
 *
 * Extracts coverage declarations from PHP 8 attributes.
 * Supports: #[CoversClass(Foo::class)]
 */
class PhpAttributeLinker implements CoverageLinkerInterface
{
    private string $attributeFqcn;

    private string $attributeShortName;

    public function __construct(string $attributeFqcn = 'PHPUnit\Framework\Attributes\CoversClass')
    {
        $this->attributeFqcn = $attributeFqcn;
        $parts = explode('\\', $attributeFqcn);
        $this->attributeShortName = end($parts);
    }

    public function supports(string $testFileContent): bool
    {
        // PHP attribute linker works on files with a class declaration
        return (bool) preg_match('/\bclass\s+\w+/', PhpComments::blank($testFileContent));
    }

    public function extractCoveredClasses(string $source, array $useMap, ?string $namespace): array
    {
        $source = PhpComments::blank($source);

        // Only consider the part of the file before the first "class " (test class)
        $classPos = preg_match('/\bclass\s+\w+/', $source, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : strlen($source);
        $beforeClass = substr($source, 0, $classPos);

        $covered = [];
        $len = strlen($beforeClass);
        $i = 0;

        while ($i < $len) {
            if ($beforeClass[$i] === '#' && $i + 1 < $len && $beforeClass[$i + 1] === '[') {
                $depth = 1;
                $start = $i + 2;
                $j = $i + 2;
                while ($j < $len && $depth > 0) {
                    if ($beforeClass[$j] === '[') {
                        $depth++;
                    } elseif ($beforeClass[$j] === ']') {
                        $depth--;
                        if ($depth === 0) {
                            $attributeContent = substr($beforeClass, $start, $j - $start);
                            array_push($covered, ...$this->parseCoversClassesFromBlock($attributeContent, $useMap, $namespace));
                            $i = $j + 1;
                            break;
                        }
                    }
                    $j++;
                }
                if ($depth !== 0) {
                    $i = $j;
                }

                continue;
            }
            $i++;
        }

        return $covered;
    }

    public function name(): string
    {
        return 'php-attribute';
    }

    /**
     * One block can group several attributes: #[CoversClass(Foo::class), CoversClass(Bar::class)]
     *
     * @return list<string>
     */
    private function parseCoversClassesFromBlock(string $attributeContent, array $useMap, ?string $classNamespace): array
    {
        $pattern = '/\b'.preg_quote($this->attributeShortName, '/').'\s*\(/';
        preg_match_all($pattern, $attributeContent, $matches, PREG_OFFSET_CAPTURE);

        $covered = [];
        foreach ($matches[0] as [$match, $offset]) {
            $arg = $this->extractBalancedParens($attributeContent, $offset + strlen($match) - 1);
            if ($arg === null) {
                continue;
            }
            $arg = rtrim(trim(preg_replace('/\s+/', ' ', $arg)), ', ');
            $fqcn = self::resolveClassReference($arg, $useMap, $classNamespace);
            if ($fqcn !== null) {
                $covered[] = $fqcn;
            }
        }

        return $covered;
    }

    /**
     * Resolve a class reference from an attribute/method argument.
     * Supports: 'FQCN', "FQCN", X::class, \FQCN::class
     */
    public static function resolveClassReference(string $arg, array $useMap, ?string $classNamespace): ?string
    {
        // String literal: 'FQCN' or "FQCN"
        if (preg_match("/^['\"]([^'\"]+)['\"]\s*$/", $arg, $strMatch)) {
            return str_replace('\\\\', '\\', $strMatch[1]);
        }

        // X::class or \FQCN::class (leading backslash = global)
        if (preg_match('/^(\\\\?)(\w+(?:\\\\\w+)*)::class\s*$/', $arg, $classMatch)) {
            $ref = str_replace('\\\\', '\\', $classMatch[2]);
            if ($classMatch[1] === '\\') {
                return $ref;
            }
            $parts = explode('\\', $ref);
            $first = $parts[0];
            if (isset($useMap[$first])) {
                $base = $useMap[$first];
                array_shift($parts);

                return $parts === [] ? $base : $base.'\\'.implode('\\', $parts);
            }
            if ($classNamespace !== null) {
                return $classNamespace.'\\'.$ref;
            }

            return $ref;
        }

        return null;
    }

    private function extractBalancedParens(string $source, int $offset): ?string
    {
        $len = strlen($source);
        if ($offset >= $len || $source[$offset] !== '(') {
            return null;
        }
        $depth = 1;
        $start = $offset + 1;
        for ($i = $start; $i < $len; $i++) {
            $c = $source[$i];
            if ($c === '(') {
                $depth++;
            } elseif ($c === ')') {
                $depth--;
                if ($depth === 0) {
                    return substr($source, $start, $i - $start);
                }
            }
        }

        return null;
    }
}
