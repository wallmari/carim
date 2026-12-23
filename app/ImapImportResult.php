<?php

namespace App;

use Throwable;

class ImapImportResult
{
    /**
     * @param  array<int, Throwable>  $transientErrors
     */
    public function __construct(
        public readonly int $importedCount = 0,
        public readonly array $transientErrors = [],
        public readonly ?Throwable $permanentError = null,
    ) {}

    public static function permanentFailure(Throwable $e): self
    {
        return new self(permanentError: $e);
    }

    public function isSuccessful(): bool
    {
        return $this->permanentError === null;
    }

    public function hasTransientErrors(): bool
    {
        return count($this->transientErrors) > 0;
    }

    public function hasPermanentError(): bool
    {
        return $this->permanentError !== null;
    }
}
