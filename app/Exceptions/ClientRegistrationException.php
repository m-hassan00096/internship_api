<?php

namespace App\Exceptions;

use App\Enums\HttpStatusCode;

class ClientRegistrationException extends BusinessLogicException
{
    public function __construct(
        string $message = '',
        HttpStatusCode $status = HttpStatusCode::BAD_REQUEST
    ) {
        parent::__construct(
            message: $message ?: __('auth.registration.failed'),
            status: $status
        );
    }
}
