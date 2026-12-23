<?php

namespace App\Exceptions;

use App\Enums\HttpStatusCode;

class ClientComparisonException extends BusinessLogicException
{
    public function __construct(
        string $message = '',
        HttpStatusCode $status = HttpStatusCode::BAD_REQUEST
    ) {
        parent::__construct(
            message: $message ?: __('client/comparisons.errors.invalid_action'),
            status: $status
        );
    }
}
