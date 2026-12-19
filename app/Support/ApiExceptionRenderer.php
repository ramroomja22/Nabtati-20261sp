<?php

namespace App\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * يحوّل أي خطأ يحدث في مسارات الـ API إلى رد JSON موحد،
 * دون كشف أي تفاصيل داخلية (مسارات ملفات، استعلامات، أسماء Models).
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e): JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            $response = $e->getResponse();

            if ($response instanceof JsonResponse) {
                return $response;
            }
        }

        return match (true) {
            $e instanceof ValidationException => ApiResponse::error(
                'The given data is invalid.', 422, $e->errors()
            ),

            $e instanceof AuthenticationException => ApiResponse::error(
                'Unauthenticated. Please log in.', 401
            ),

            $e instanceof AccessDeniedHttpException => ApiResponse::error(
                $e->getMessage() ?: 'You are not allowed to perform this action.', 403
            ),

            // يشمل أيضاً ModelNotFoundException (مثلاً طلب برقم غير موجود)
            $e instanceof NotFoundHttpException => ApiResponse::error(
                'The requested resource was not found.', 404
            ),

            $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                'This HTTP method is not allowed for this endpoint.', 405
            ),

            $e instanceof TooManyRequestsHttpException => ApiResponse::error(
                'Too many requests. Please try again later.', 429
            ),

            $e instanceof HttpExceptionInterface => ApiResponse::error(
                $e->getMessage() ?: (Response::$statusTexts[$e->getStatusCode()] ?? 'Error'),
                $e->getStatusCode()
            ),

            default => self::serverError($e),
        };
    }

    private static function serverError(Throwable $e): JsonResponse
    {
        // في وضع التطوير فقط نُظهر سبب الخطأ لتسهيل الإصلاح
        $errors = config('app.debug')
            ? ['debug' => [$e->getMessage().' in '.basename($e->getFile()).':'.$e->getLine()]]
            : null;

        return ApiResponse::error('Server error. Please try again later.', 500, $errors);
    }
}
