<?php

namespace App\Http\Middleware;

use App\Support\ArabicUi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Arabic locale: translate the French texts left in the rendered screens (see App\Support\ArabicUi). */
class TranslateArabicUi
{
    public function handle(Request $request, Closure $next): Response
    {
        // the message of the previous action, shown by the page (green card / red toast)
        if (App::getLocale() === 'ar' && $request->hasSession()) {
            foreach (['success', 'error'] as $key) {
                $msg = $request->session()->get($key);
                if (is_string($msg) && $msg !== '' && ($ar = ArabicUi::lookup($msg)) !== null) {
                    $request->session()->put($key, $ar);
                }
            }
        }

        $response = $next($request);

        if (App::getLocale() !== 'ar' || ! auth()->check()) {
            return $response;
        }
        // printed documents (tickets, cheques, traites, PDF) keep their own language
        $route = (string) optional($request->route())->getName();
        if ($route !== '' && preg_match('/(\.print|\.ticket|\.imprimer|pdf)/', $route)) {
            return $response;
        }
        if ($response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            || $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            return $response;
        }
        $type = (string) $response->headers->get('Content-Type', '');
        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return $response;
        }
        try {
            if (str_contains($type, 'text/html')) {
                $response->setContent(ArabicUi::html($content));
            } elseif (str_contains($type, 'json') && $request->hasHeader('X-Livewire')) {
                $response->setContent(ArabicUi::livewireJson($content));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }
}
