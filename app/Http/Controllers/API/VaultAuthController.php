<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\VaultSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VaultAuthController extends Controller
{
    public function unlock(Request $request)
    {
        $request->validate([
            'password' => 'required|string'
        ]);

        $user = auth()->user();

        // ?? Check SAME login password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'error' => 'Invalid password'
            ], 403);
        }

        // ?? Create vault session
        $plainToken = Str::random(64);

        VaultSession::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(5)
        ]);

        return response()->json([
            'vault_token' => $plainToken,
            'expires_at' => now()->addMinutes(5)
        ]);
    }
}
