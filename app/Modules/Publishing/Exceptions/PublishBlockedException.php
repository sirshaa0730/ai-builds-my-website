<?php

namespace App\Modules\Publishing\Exceptions;

use RuntimeException;

class PublishBlockedException extends RuntimeException
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        string $message,
        public readonly array $reasons = [],
    ) {
        parent::__construct($message);
    }
}
