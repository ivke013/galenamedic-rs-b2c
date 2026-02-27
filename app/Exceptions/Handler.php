<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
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

    /**
     * Render an exception into an HTTP response.
     * Redirect invalid/expired verification links to login with a friendly message.
     */
    public function render($request, Throwable $e)
    {
        if ($e instanceof InvalidSignatureException && $request->is('verify-email/*')) {
            return redirect()->route('login')
                ->with('error', __('customer::customer.verification_failed'));
        }

        return parent::render($request, $e);
    }
}
