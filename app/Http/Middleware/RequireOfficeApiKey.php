<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireOfficeApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('services.office_api.require_key') && ! ApiKey::matchesKey($request->header('X-API-Key'))) {
            return response()->json(['message' => 'API key tidak ada atau tidak valid.'], 401);
        }

        return $next($request);
    }
}
