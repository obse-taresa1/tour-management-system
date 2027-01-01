<?php
declare(strict_types=1);

namespace Tour\Core;

use Throwable;

final class ErrorHandler
{
    public static function response(Throwable $error): Response
    {
        if ($error instanceof HttpException) {
            $body = ['code' => $error->errorCode, 'message' => $error->getMessage()];
            if ($error->details !== []) {
                $body['details'] = $error->details;
            }
            return Response::json(['error' => $body], $error->status, $error->headers);
        }
        // Log only the exception type here. SQL and credentials must stay out of HTTP responses.
        error_log('Tour API failure: ' . get_class($error));
        return Response::json(['error' => ['code' => 'internal_error', 'message' => 'Internal server error.']], 500);
    }
}
