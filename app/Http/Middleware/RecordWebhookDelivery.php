<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RecordWebhookDelivery
{
    public function handle(Request $request, Closure $next, string $provider): Response
    {
        try {
            $response = $next($request);
            $status = $response->getStatusCode();

            return $response;
        } catch (Throwable $exception) {
            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
            throw $exception;
        } finally {
            try {
                DB::table('webhook_delivery_summaries')->upsert([
                    'minute' => now()->startOfMinute()->toDateTimeString(), 'provider' => $provider,
                    'http_status' => $status, 'deliveries' => 1,
                ], ['minute', 'provider', 'http_status'], ['deliveries' => DB::raw('deliveries + 1')]);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
