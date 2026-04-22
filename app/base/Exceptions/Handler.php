<?php

namespace App\Exceptions;

use App\Common\ErrorCodes;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Key\Constants as KeyConstants;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            if ($e instanceof ValidationException) {
                return $this->toApiErrorResponse(
                    '请求参数校验失败',
                    KeyConstants::SYS_INPUT_INVALID,
                    ['errors' => $e->errors()],
                    422
                );
            }

            if ($e instanceof AuthenticationException) {
                return $this->toApiErrorResponse('未登录或登录已失效', KeyConstants::SYS_NO_USER, [], 401);
            }

            $message = config('app.debug') ? $e->getMessage() : '服务器内部错误';
            $code = (int) $e->getCode();

            return $this->toApiErrorResponse($message, $code > 0 ? $code : KeyConstants::SYS_ERROR_DEFAULT, [], 500);
        }

        return parent::render($request, $e);
    }

    protected function toApiErrorResponse(string $msg, int $status, array $data = [], int $httpCode = 200): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'msg' => $msg,
            'success' => false,
            'data' => $data,
        ], $httpCode);
    }
}
