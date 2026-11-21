<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Psr\Log\LogLevel;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<Throwable>, LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'token',
        't',
        'val_id',
        'store_password',
        'store_passwd',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (QueryException $e, $request) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $message = $request->is('admin/payouts/*', 'admin/orders/*/refund') ? 'রেফারেন্সটি ইতিমধ্যে ব্যবহার করা হয়েছে। টাকা আবার পাঠাবেন না; আগের রেকর্ড যাচাই করুন।' : 'রেকর্ডটি ইতিমধ্যে আছে। তথ্য মিলিয়ে আবার চেষ্টা করুন।';

                return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->withErrors(['record' => $message]);
            }
        });
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    protected function prepareResponse($request, Throwable $e)
    {
        if (! $this->isHttpException($e)) {
            $e = new \Symfony\Component\HttpKernel\Exception\HttpException(500, '', $e);
        }
        return parent::prepareResponse($request, $e);
    }

    protected function renderExceptionResponse($request, Throwable $e)
    {
        $status = $this->isHttpException($e) ? $e->getStatusCode() : 500;
        if ($request->expectsJson() && $status >= 500) {
            return response()->json(['message' => 'সার্ভারে সাময়িক সমস্যা হয়েছে। একটু পরে চেষ্টা করুন।'], $status, $this->isHttpException($e) ? $e->getHeaders() : []);
        }
        return parent::renderExceptionResponse($request, $e);
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        $role = in_array('admin', $exception->guards(), true) || $request->is('admin', 'admin/*', 'account/admin/*') ? 'admin' : ($request->is('restaurant', 'restaurant/*', 'account/restaurant/*') ? 'restaurant' : 'user');
        $login = route($role.'.login');
        if ($request->expectsJson()) {
            return response()->json(['message' => 'লগইন করুন।', 'redirect' => $login, 'auth_required' => true], 401)->header('X-Login-Url', $login);
        }
        return redirect()->guest($login);
    }
}
