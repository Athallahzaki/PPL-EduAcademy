<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureRole;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'account.active' => EnsureAccountIsActive::class,
            'password.changed' => EnsurePasswordChanged::class,
            'onboarded' => EnsureOnboarded::class,
            'role' => EnsureRole::class,
        ]);

        $middleware->redirectUsersTo(function () {
            $route = auth()->user()?->dashboardRoute();

            return $route && \Illuminate\Support\Facades\Route::has($route) ? route($route) : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'The uploaded file is too large and exceeds the server upload limit. Please upload a smaller file.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => [
                        'file' => [$message],
                    ],
                ], 413);
            }

            // ValidatePostSize runs before EncryptCookies and StartSession, so decrypt the
            // session cookie and save the session manually so flashed errors survive redirect.
            $session = $request->hasSession()
                ? $request->session()
                : tap(app('session')->driver(), function ($driver) use ($request): void {
                    $cookieName = $driver->getName();
                    $rawCookie = $request->cookies->get($cookieName);

                    if (is_string($rawCookie)) {
                        $sessionId = null;

                        try {
                            $encrypter = app('encrypter');
                            $decrypted = $encrypter->decrypt($rawCookie, false);
                            $sessionId = CookieValuePrefix::validate($cookieName, $decrypted, $encrypter->getKey());
                        } catch (\Throwable) {
                            if ($driver->isValidId($rawCookie)) {
                                $sessionId = $rawCookie;
                            }
                        }

                        if ($sessionId !== null) {
                            $driver->setId($sessionId);
                        }
                    }

                    $driver->start();
                    $request->setLaravelSession($driver);
                });

            $errorBag = (new ViewErrorBag)->put('default', new MessageBag([
                'file' => [$message],
                'banner' => [$message],
                'cv' => [$message],
                'document' => [$message],
            ]));

            $session->flash('errors', $errorBag);
            $session->flash('error', $message);
            $session->save();

            return redirect()->back();
        });
    })->create();
