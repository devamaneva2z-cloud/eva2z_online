<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\VaultSession;


class VaultUnlocked
{
    public function handle($request, Closure $next)
    {
        $vaultToken = $request->header('X-Vault-Token');

        if (!$vaultToken) {
            return response()->json([
                'error' => 'Vault locked'
            ], 423);
        }

        $session = VaultSession::where('token', hash('sha256', $vaultToken))
            ->where('expires_at', '>', now())
            ->first();

        if (!$session || $session->user_id !== auth()->id()) {
            return response()->json([
                'error' => 'Vault session expired'
            ], 423);
        }

        return $next($request);
    }
}
