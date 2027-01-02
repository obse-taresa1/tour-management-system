<?php
declare(strict_types=1);

namespace Tour\Core;

use Throwable;

final class ErrorHandler
{
    public static function response(Throwable $error): Response
    {
        if ($error instanceof HttpException) {
            return Response::error($error->errorCode, $error->getMessage(), $error->status, $error->details, $error->headers);
        }
        if ($error instanceof \PDOException) {
            $code = $error->errorInfo[1] ?? null;
            if (in_array($code, [1062, 1451, 1452], true)) {
                return Response::error('record_conflict', 'The record conflicts with existing data.', 409);
            }
            if ($code === 3819) {
                return Response::error('constraint_failed', 'A database constraint was not satisfied.', 422);
            }
            if (in_array($code, [1040, 2002, 2003, 2006, 2013], true)) {
                return Response::error('service_unavailable', 'Database service is temporarily unavailable.', 503, [], ['Retry-After' => '5']);
            }
            if (in_array($code, [1205, 1213], true)) {
                return Response::error('transaction_busy', 'Please retry the operation.', 503, [], ['Retry-After' => '1']);
            }
        }
        // Log only the exception type here. SQL and credentials must stay out of HTTP responses.
        error_log('Tour API failure: ' . get_class($error));
        return Response::error('internal_error', 'Internal server error.', 500);
    }
}
