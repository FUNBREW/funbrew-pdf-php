<?php

namespace Funbrew\Pdf;

class FunbrewException extends \RuntimeException
{
    /**
     * @param string|null $errorCode The API's "error" value (e.g. "monthly_limit"), or null if there is none
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
