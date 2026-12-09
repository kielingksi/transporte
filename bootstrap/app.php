<?php

use App\Http\Middleware\GarantirPerfil;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'perfil' => GarantirPerfil::class,
        ]);
        $middleware->redirectGuestsTo('/');
        $middleware->redirectUsersTo('/painel');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $excecao, Request $pedido) {
            if ($pedido->expectsJson()) {
                return null;
            }

            return response()->view('erros.perfil', [
                'titulo' => 'Não encontrado',
                'mensagem' => 'Não encontrei isso nesta empresa.',
            ], 404);
        });
        $exceptions->render(function (HttpException $excecao, Request $pedido) {
            if ($excecao->getStatusCode() === 403 && ! $pedido->expectsJson()) {
                return response()->view('erros.perfil', [
                    'titulo' => 'Acesso negado',
                    'mensagem' => $excecao->getMessage(),
                ], 403);
            }
        });
    })->create();
