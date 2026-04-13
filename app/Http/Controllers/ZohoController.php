<?php

namespace App\Http\Controllers;

use App\Services\ZohoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ZohoController extends Controller
{
    protected $zoho;

    public function __construct(ZohoService $zoho)
    {
        $this->zoho = $zoho;
    }

    public function callback(Request $request)
{
    $code = $request->get('code');

    if (!$code) {
        return 'Missing code from Zoho';
    }
    
    $response = Http::asForm()->post('https://accounts.zoho.in/oauth/v2/token', [
        'grant_type'    => 'authorization_code',
        'client_id'     => config('services.zoho.client_id'),
        'client_secret' => config('services.zoho.client_secret'),
        'redirect_uri'  => config('services.zoho.redirect_uri'),
        'code'          => $code,
    ]);
    
    if (!$response->successful()) {
        return 'Error from Zoho: ' . $response->body();
    }

    $data = $response->json();

    $this->zoho->saveTokens($data);

    return 'Zoho tokens saved successfully!';
}


public function newstoreleadsheet(Request $request)
    {

    
        // ✅ Validate incoming data
        $request->validate([
            'first_name' => 'nullable|string',
            'last_name'  => 'nullable|string',
            'phone_number' => 'required|string',
            'email'      => 'nullable|email',

            // 🔹 Meta custom fields (nullable)
            'city' => 'nullable|string',
            'budget' => 'nullable|string',
            // 'start_time' => 'nullable|string',
        ]);

        // ✅ Directly send to Zoho (NO DB)
        $zohoResponse = app(\App\Services\ZohoService::class)
            ->newsendLeadToZoho((object) $request->all());
        // ❌ Zoho error
        if (isset($zohoResponse['error'])) {
            return response()->json([
                'status'  => false,
                'message' => $zohoResponse['error']
            ], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Lead sent to Zoho successfully',
            'data'    => $zohoResponse
        ]);
    }
    
}
