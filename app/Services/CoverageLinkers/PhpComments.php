<?php

declare(strict_types=1);

namespace App\Services\CoverageLinkers;

/**
 * Specs: S004
 */
final class PhpComments
{
    /**
     * Replace comments with spaces so prose and disabled code are never read as declarations.
     * Byte offsets and line breaks are preserved.
     */
    public static function blank(string $source): string
    {
        $result = '';
        foreach (token_get_all($source) as $token) {
            if (! is_array($token)) {
                $result .= $token;

                continue;
            }
            $result .= in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)
                ? preg_replace('/[^\r\n]/', ' ', $token[1])
                : $token[1];
        }

        return $result;
    }
}
