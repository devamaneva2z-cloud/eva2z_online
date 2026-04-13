<?php

namespace App\Services;

use App\Models\ZohoToken;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ZohoService
{
    protected function accountsBase()
    {
        return 'https://accounts.zoho.in';
    }

    protected function apiBase()
    {
        return 'https://www.zohoapis.in';
    }

    protected function getTokenModel()
    {
        return ZohoToken::first();
    }

    // ---------------------- Save Tokens -----------------------
    public function saveTokens(array $data)
    {
        $old = ZohoToken::first();
        $expires = now()->addSeconds($data['expires_in'] ?? 3600);

        DB::table('zoho_tokens')->updateOrInsert(
            ['id' => 1],
            [
                'access_token'  => $data['access_token'] ?? ($old->access_token ?? null),
                'refresh_token' => $data['refresh_token'] ?? ($old->refresh_token ?? null),
                'expires_at'    => $expires,
                'updated_at'    => now(),
                'created_at'    => $old->created_at ?? now(),
            ]
        );
    }

    // ---------------------- Refresh Token -----------------------
    public function refreshAccessToken()
    {
        $token = $this->getTokenModel();

        if (!$token || !$token->refresh_token) {
            return null;
        }

        $response = Http::asForm()->post(
            $this->accountsBase() . '/oauth/v2/token',
            [
                'grant_type'    => 'refresh_token',
                'client_id'     => config('services.zoho.client_id'),
                'client_secret' => config('services.zoho.client_secret'),
                'refresh_token' => $token->refresh_token,
            ]
        );

        if ($response->successful()) {
            $data = $response->json();
            $this->saveTokens($data);
            return $data['access_token'] ?? null;
        }

        return null;
    }

    // ---------------------- Get Access Token -----------------------
    public function getAccessToken()
    {
        $token = $this->getTokenModel();

        if (!$token || !$token->access_token) {
            return null;
        }

        $expires_at = $token->expires_at ? Carbon::parse($token->expires_at) : null;

        if ($expires_at && $expires_at->lt(Carbon::now()->addMinute())) {
            return $this->refreshAccessToken();
        }

        return $token->access_token;
    }

    // ---------------------- Send to Zoho CRM (Contacts) -----------------------
    public function sendSignupToZoho($user)
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            return ['error' => 'Zoho access token missing'];
        }
        $phone = $user->phone;

        if ($phone) {
        // remove spaces, hyphen etc
        $phone = preg_replace('/\s+/', '', $phone);

        // remove +91 if exists
        if (str_starts_with($phone, '+91')) {
            $phone = substr($phone, 3);
        }
    }

        $url = $this->apiBase() . '/crm/v2/Contacts';

        $payload = [
            "data" => [
                [
                    "First_Name"  => $user->name,
                    "Last_Name"   => $user->name,
                    "Email"       => $user->email,
                    "Phone"       => $phone,
                    "Description" => "Signup user from mobile app"
                ]
            ]
        ];
        $response = Http::withHeaders([
            "Authorization" => "Zoho-oauthtoken $accessToken",
            "Content-Type"  => "application/json",
        ])->post($url, $payload);

        return $response->json();
    }

    // ---------------------- Create Deal in Zoho CRM -----------------------

public function createDealFromPayment($order, $user)
{
    $accessToken = $this->getAccessToken();

    if (!$accessToken) {
        \Log::error("Zoho access token missing during deal creation");
        return ['error' => 'Zoho access token missing'];
    }

    $url = $this->apiBase() . '/crm/v2/Deals';

    // --------------------------------
    // PRODUCT DETAILS (Multi-line text)
    // --------------------------------
    $productText = "Product Details:\n\n";

    foreach ($order->items as $item) {
        $productName = $item->product->name ?? 'Unknown Product';
        $qty         = $item->quantity;
        $unitPrice   = $item->price;
        $total       = $qty * $unitPrice;

        $productText .= "{$productName} - Qty: {$qty} - Total: ?{$total}\n";
    }

    $productText .= "\nGrand Total: ?" . $order->final_amount;


    // --------------------------------
    // ZOHO DEAL PAYLOAD (Minimal)
    // --------------------------------
    $payload = [
        "data" => [
            [
                // ? DEAL INFORMATION ?
                "Deal_Name" => "Order #" . $order->merchant_order_id,
                "Stage"     => $order->status === "SUCCESS" ? "Closed Won" : "Closed Lost",
                "Amount"    => $order->amount,

                // ? USER INFORMATION ?
                "username"  => $user->name,
                "Phone"     => $user->phone,
                "Email"     => $user->email,

                // ? PRODUCT INFORMATION ?
                "product_details" => $productText,
            ]
        ]
    ];


    // --------------------------------
    // SEND REQUEST TO ZOHO
    // --------------------------------
    $response = Http::withHeaders([
        "Authorization" => "Zoho-oauthtoken $accessToken",
        "Content-Type"  => "application/json",
    ])->post($url, $payload);

    \Log::info("ZOHO DEAL API RESPONSE:", $response->json());

    return $response->json();
}


    public function sendAnswerToZoho($user, $answer)
{
    $token = $this->getAccessToken();
    if (!$token) return;

    $module = "User_Answers";
    $url = $this->apiBase() . "/crm/v2/$module";

    $payload = [
        "data" => [
            [
                "Name"       => $user->name,     // Correct API field
                "Phone"      => $user->phone,    // Correct API field
                "Email"      => $user->email,    // Correct API field
                "Questions"  => $answer,         // Correct API field
            ]
        ]
    ];

    return Http::withHeaders([
        "Authorization" => "Zoho-oauthtoken $token",
    ])->post($url, $payload)->json();
}

   public function sendLeadToZoho($lead)
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            return ['error' => 'Zoho access token missing'];
        }

        $url = $this->apiBase() . '/crm/v2/Leads';
        $phone = $lead->phone_number;
        $budget = "yes,_available_immediately";

        $payload = [
            "data" => [
                [
                    "Company"     => $lead->company ?? "Meta Lead",
                    "First_Name"  => $lead->first_name ?? "",
                    "Last_Name"   => $lead->first_name ?? "Meta Lead",
                    "Email"       => $lead->email ?? null,
                    "Phone"       => $phone,
                    "Lead_Source" => $lead->lead_source ?? null,

                    // ===== META FORM CUSTOM FIELDS (EXACT API NAMES) =====
                    "what_is_your_monthly_earning_goal" =>
                    $lead->what_is_your_monthly_earning_goal,
                     
                    // "kya_aap_khud_company_business_run_karenge"=>
                    // $lead->kya_aap_khud_company_business_run_karenge,

                    "do_you_have_the_required_investment_budget"=>
                    $lead->do_you_have_the_required_investment_budget_,

                    "do_you_have_space_to_park_12_scooters" =>
                    $lead->do_you_have_space_to_park_12_scooters ?? null,

                    "when_do_you_want_to_start_this_business" =>
                    $lead->when_do_you_want_to_start_this_business ?? null,

                    "where_do_you_plan_to_run_this_dealership" =>
                    $lead->where_do_you_plan_to_run_this_dealership ?? null,
                ]
            ]
        ]; 

        $response = Http::withHeaders([
            "Authorization" => "Zoho-oauthtoken $accessToken",
            "Content-Type"  => "application/json",
        ])->post($url, $payload);

        return $response->json();
    }

     public function newsendLeadToZoho($lead)
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            return ['error' => 'Zoho access token missing'];
        }

        $url = $this->apiBase() . '/crm/v2/Leads';
        $phone = $lead->phone_number;
        $budget = "yes,_available_immediately";

        $payload = [
            "data" => [
                [
                    "Company"     => $lead->company ?? "Meta Lead",
                    "First_Name"  => $lead->first_name ?? "",
                    "Last_Name"   => $lead->first_name ?? "Meta Lead",
                    "Phone"       => $phone,
                    "Email"       => $lead->email ?? null,
                    "city"       => $lead->city ?? null,
                    "budget"       => $lead->budget ?? null,
                    "Lead_Source" => $lead->lead_source ?? null,

                    // ===== META FORM CUSTOM FIELDS (EXACT API NAMES) =====

                    // "kya_aap_khud_company/business_run_karenge?" =>
                    // $lead->kya_aap_khud_company_business_run_karenge,
                    // "what_is_your_monthly_earning_goal" =>
                    // $lead->what_is_your_monthly_earning_goal,

                    "do_you_have_the_required_investment_budget_" =>
                    $lead->do_you_have_the_required_investment_budget_ ?? null,

                    "do_you_have_space_to_park_12_scooters" =>
                    $lead->do_you_have_space_to_park_12_scooters ?? null,

                    "when_do_you_want_to_start_this_business" =>
                    $lead->when_do_you_want_to_start_this_business ?? null,

                    "where_do_you_plan_to_run_this_dealership" =>
                    $lead->where_do_you_plan_to_run_this_dealership ?? null,
                ]
            ]
        ];

        $response = Http::withHeaders([
            "Authorization" => "Zoho-oauthtoken $accessToken",
            "Content-Type"  => "application/json",
        ])->post($url, $payload);

        return $response->json();
    }

    }
