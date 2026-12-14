<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Psr\Log\LogLevel;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * Log levels other than the default, by exception type: none.
     *
     * @var array<class-string<Throwable>, LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * Exception types never logged, besides Laravel's own list: none.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * Inputs never kept in the session when validation fails, nor shown in
     * an error report.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Errors are reported as Laravel does by default. The API always answers
     * in JSON (422 for validation, 401 when not signed in), even when a client
     * forgets the Accept header: never a redirect.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {});

        $this->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    }
}
