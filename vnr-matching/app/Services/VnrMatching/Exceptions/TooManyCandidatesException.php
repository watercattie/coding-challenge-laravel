<?php

namespace App\Services\VnrMatching\Exceptions;

use RuntimeException;

class TooManyCandidatesException extends RuntimeException
{
    public function __construct(
        string $inputVnr,
        int $maxCandidates,
        int $actualCount = null
    ) {
        $message = "VNR candidate generation exceeded limit of {$maxCandidates}. ".
                   "Input: '{$inputVnr}'. Check rule configuration.";

        if ($actualCount !== null) {
            $message .= " Generated: {$actualCount}";
        }

        parent::__construct($message);
    }
}
