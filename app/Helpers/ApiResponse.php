<?php

namespace App\Helpers;

use App\Enums\HttpStatusCode;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        ?string $message = null,
        HttpStatusCode $status = HttpStatusCode::OK
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status->value);
    }

    public static function error(
        ?string $message = null,
        HttpStatusCode $status = HttpStatusCode::BAD_REQUEST,
        mixed $errors = null
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $status->value);
    }
}
