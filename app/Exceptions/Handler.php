<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
        $this->renderable(function (
            AuthenticationException $e,
            Request $request
        ): ?JsonResponse {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return null;
        });

        $this->renderable(function (
            AccessDeniedHttpException $e,
            Request $request
        ): ?JsonResponse {
            if (
                $request->is('api/*')
                && $e->getPrevious() instanceof AuthorizationException
            ) {
                return response()->json([
                    'error' => 'この操作を実行する権限がありません。',
                ], 403);
            }

            return null;
        });

        $this->renderable(function (
            ValidationException $e,
            Request $request
        ): ?JsonResponse {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return null;
        });

        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (
            NotFoundHttpException $e,
            Request $request
        ): ?JsonResponse {
            if (
                $request->is('api/*')
                && $e->getPrevious() instanceof ModelNotFoundException
            ) {
                return response()->json([
                    'error' => '勤怠情報が見つかりませんでした。',
                ], 404);
            }

            return null;
        });
    }
}
