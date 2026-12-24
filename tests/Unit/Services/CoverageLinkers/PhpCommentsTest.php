<?php

declare(strict_types=1);

// Specs: S004-FR-005

namespace Tests\Unit\Services\CoverageLinkers;

use App\Services\CoverageLinkers\PestCoversLinker;
use App\Services\CoverageLinkers\PhpComments;
use PHPUnit\Framework\TestCase;

class PhpCommentsTest extends TestCase
{
    public function test_blanks_comments_without_moving_code(): void
    {
        $source = "<?php\n// covers(Old::class);\n\$url = 'http://example.test'; /* a\nb */ #[Attr]\nit('x');";
        $blanked = PhpComments::blank($source);

        expect(strlen($blanked))->toBe(strlen($source));
        expect(substr_count($blanked, "\n"))->toBe(substr_count($source, "\n"));
        expect($blanked)->toContain("'http://example.test'")->toContain('#[Attr]')->not->toContain('Old');
    }

    public function test_pest_linker_ignores_disabled_declarations(): void
    {
        $source = "<?php\n// covers(Old::class);\ncovers(Current::class);\nit('works', fn () => true);";

        expect((new PestCoversLinker)->extractCoveredClasses($source, [], null))->toBe(['Current']);
    }
}
