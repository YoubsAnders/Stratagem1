<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Throwable;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request; // Import Request for render method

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
        // Handle AuthenticationException for API requests
        // This renderable callback will now be the primary handler for AuthenticationException
        // when the request expects JSON.
        $this->renderable(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return new JsonResponse([
                    'error' => 'Unauthenticated',
                    'message' => 'Authentication is required to access this resource.',
                    'status_code' => 401,
                    'timestamp' => now()->toIso8601String(),
                ], 401);
            }
        });

        // Handle ValidationException
        $this->renderable(function (ValidationException $e, Request $request) {
            if ($request->expectsJson()) {
                return new JsonResponse([
                    'error' => 'Validation Failed',
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                    'status_code' => 422,
                    'timestamp' => now()->toIso8601String(),
                ], 422);
            }
        });

        // Handle NotFoundHttpException
        $this->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return new JsonResponse([
                    'error' => 'Not Found',
                    'message' => 'The requested resource was not found.',
                    'status_code' => 404,
                    'timestamp' => now()->toIso8601String(),
                ], 404);
            }
        });

        // Handle MethodNotAllowedHttpException
        $this->renderable(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return new JsonResponse([
                    'error' => 'Method Not Allowed',
                    'message' => 'The requested method is not supported for this route.',
                    'allowed_methods' => $e->getHeaders()['Allow'] ?? [],
                    'status_code' => 405,
                    'timestamp' => now()->toIso8601String(),
                ], 405);
            }
        });

        // General catch-all for any other Throwable (unexpected errors)
        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->expectsJson()) {
                Log::error($e); // Log the full exception in production

                return new JsonResponse([
                    'error' => 'Internal Server Error',
                    'message' => 'An unexpected error occurred.',
                    'details' => config('app.debug') ? $e->getMessage() : null,
                    'file' => config('app.debug') ? $e->getFile() : null,
                    'line' => config('app.debug') ? $e->getLine() : null,
                    'trace' => config('app.debug') ? explode("\n", $e->getTraceAsString()) : null,
                    'status_code' => 500,
                    'timestamp' => now()->toIso8601String(),
                ], 500);
            }
        });
    }

    /**
     * Render an exception into an HTTP response.
     * This method is the ultimate override for rendering exceptions.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $e
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $e)
    {
        // If the request expects JSON, we explicitly handle it here
        // to ensure our custom JSON format is always used.
        if ($request->expectsJson()) {
            // Iterate through all registered renderable callbacks.
            // The first one that returns a response will be used.
            foreach ($this->renderCallbacks as $callback) {
                if ($response = $callback($e, $request)) {
                    return $response;
                }
            }

            // Fallback for any exception not specifically handled by a renderable callback.
            // This ensures a JSON response even if no specific handler matches.
            $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
            $statusCode = $statusCode < 100 || $statusCode >= 600 ? 500 : $statusCode; // Ensure valid status code

            Log::error($e); // Log the exception

            return new JsonResponse([
                'error' => 'Internal Server Error',
                'message' => config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
                'details' => config('app.debug') ? $e->getMessage() : null,
                'file' => config('app.debug') ? $e->getFile() : null,
                'line' => config('app.debug') ? $e->getLine() : null,
                'trace' => config('app.debug') ? explode("\n", $e->getTraceAsString()) : null,
                'status_code' => $statusCode,
                'timestamp' => now()->toIso8601String(),
            ], $statusCode);
        }

        // For non-JSON requests, fall back to Laravel's default rendering
        return parent::render($request, $e);
    }

    /**
     * Convert an authentication exception into an unauthenticated response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Auth\AuthenticationException  $exception
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        // This method is now specifically for non-JSON (web) requests,
        // redirecting them to the login page.
        // The JSON handling for AuthenticationException is now in the register() method's renderable.
        return redirect()->guest($exception->redirectTo() ?? route('login'));
    }
}
