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
        if ($error instanceof \PDOException) {
            $code = $error->errorInfo[1] ?? null;
            if (in_array($code, [1062, 1451, 1452], true)) {
                return Response::json(['error' => ['code' => 'record_conflict', 'message' => 'The record conflicts with existing data.']], 409);
            }
            if ($code === 3819) {
                return Response::json(['error' => ['code' => 'constraint_failed', 'message' => 'A database constraint was not satisfied.']], 422);
            }
            if (in_array($code, [1205, 1213], true)) {
                return Response::json(['error' => ['code' => 'transaction_busy', 'message' => 'Please retry the operation.']], 503, ['Retry-After' => '1']);
            }
        }
        // Log only the exception type here. SQL and credentials must stay out of HTTP responses.
        error_log('Tour API failure: ' . get_class($error));
        return Response::json(['error' => ['code' => 'internal_error', 'message' => 'Internal server error.']], 500);
    }
}
