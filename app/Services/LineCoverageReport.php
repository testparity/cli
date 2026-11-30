<?php

declare(strict_types=1);

namespace App\Services;

/** Builds source identity and exact associated-test evidence, never inferred from percentages. */
class LineCoverageReport
{
    public function build(string $source, string $absolute, string $relative, string $test, bool $testExists, array $data, ?SuiteCoverageComparison $suite = null): array
    {
        $report = ['version' => 1, 'complete' => false];
        $contents = is_readable($source) ? file_get_contents($source) : false;
        if ($contents === false) {
            return $report + ['reason' => 'Source file is unreadable.'];
        }
        $lines = $contents === '' ? [] : preg_split('/\r\n|\n|\r/', $contents);
        if ($lines !== [] && preg_match('/(?:\r\n|\n|\r)$/', $contents)) {
            array_pop($lines);
        }
        $report['sourceHash'] = hash('sha256', $contents);
        $report['lineHashes'] = array_map(fn (string $line): string => hash('sha256', $line), $lines);
        if (! ($data['attributionComplete'] ?? false)) {
            return $report + ['reason' => 'Complete test-attributed coverage is unavailable.'];
        }
        $executable = $data['executableLines'][$absolute] ?? $data['executableLines'][$relative] ?? null;
        $total = $data['totalExecutable'][$absolute] ?? $data['totalExecutable'][$relative] ?? 0;
        $observed = $data['observedLines'][$absolute] ?? $data['observedLines'][$relative] ?? null;
        if ($executable === null && $suite !== null && $observed !== null) {
            $executable = $suite->nativeExecutableLines($absolute, $relative, $total, $observed);
        }
        if ($executable === null || count($executable) !== $total || count(array_unique($executable)) !== count($executable)) {
            return $report + ['reason' => 'Complete executable line metadata is unavailable.'];
        }
        foreach ($executable as $line) {
            if (! is_int($line) || $line < 1 || $line > count($lines)) {
                return $report + ['reason' => 'Executable line metadata does not match the source.'];
            }
        }
        sort($executable, SORT_NUMERIC);
        $suiteLines = $suite !== null && $observed !== null
            ? $suite->nativeExecutableLines($absolute, $relative, $total, $observed)
            : null;
        $canonicalLines = $suiteLines ?? $executable;
        foreach ($data['lineSignaturesByTest'] ?? [] as $testName => $files) {
            if (! isset($files[$relative])) {
                continue;
            }
            $testLines = $data['executableLinesByTest'][$testName][$relative] ?? null;
            if ($suiteLines !== null) {
                if (! is_array($testLines) || array_diff($testLines, $canonicalLines) !== []) {
                    return $report + ['reason' => 'Per-test executable lines are outside full-suite metadata.'];
                }
            } elseif ($files[$relative] !== SuiteCoverageComparison::lineSignature($canonicalLines)) {
                return $report + ['reason' => 'Per-test reports have inconsistent executable lines.'];
            }
        }
        if ($testExists && is_array($data['reportedTests'] ?? null)) {
            $signature = $data['lineSignaturesByTest'][$test][$relative] ?? null;
            $associatedLines = $data['executableLinesByTest'][$test][$relative] ?? null;
            $associatedMetadataMatches = $suiteLines !== null
                ? is_array($associatedLines) && array_diff($associatedLines, $canonicalLines) === []
                : $signature === SuiteCoverageComparison::lineSignature($canonicalLines);
            if (! in_array($test, $data['reportedTests'], true) || ! $associatedMetadataMatches) {
                return $report + ['reason' => 'The associated test report is absent or has inconsistent executable lines.'];
            }
        }
        $covered = [];
        $perLine = $data['lineCoverage'][$absolute] ?? $data['lineCoverage'][$relative] ?? [];
        foreach ($perLine as $line => $tests) {
            if (! is_int($line) || ! in_array($line, $executable, true)) {
                return $report + ['reason' => 'Attributed lines are outside executable line metadata.'];
            }
            foreach ($tests as $identifier) {
                $class = explode('::', $identifier, 2)[0];
                if (str_starts_with($class, 'P\\')) {
                    $class = substr($class, 2);
                }
                if ($testExists && $class === $test) {
                    $covered[] = (int) $line;
                    break;
                }
            }
        }
        sort($covered, SORT_NUMERIC);
        $report['complete'] = true;
        $report['executableLines'] = $executable;
        $report['coveredLines'] = $covered;

        return $report;
    }
}
