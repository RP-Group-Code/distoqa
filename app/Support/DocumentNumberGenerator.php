<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    public static function next(string $table, string $prefix, string $code): string
    {
        $dateSuffix = now()->format('ymd');
        $documentCode = $prefix.$code;
        $pattern = sprintf('%s-DQA-%s-%%', $documentCode, $dateSuffix);

        $docNumbers = DB::table($table)
            ->where('doc_no', 'like', $pattern)
            ->pluck('doc_no');

        $maxSequence = 0;

        foreach ($docNumbers as $docNo) {
            if (preg_match('/^' . preg_quote($documentCode, '/') . '-DQA-' . preg_quote($dateSuffix, '/') . '-(\d{4})$/', $docNo, $matches)) {
                $sequence = (int) $matches[1];
                $maxSequence = max($maxSequence, $sequence);
            }
        }

        $nextSequence = str_pad((string) ($maxSequence + 1), 4, '0', STR_PAD_LEFT);

        return sprintf('%s-DQA-%s-%s', $documentCode, $dateSuffix, $nextSequence);
    }
}
