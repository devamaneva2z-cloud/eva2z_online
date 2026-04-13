<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class PhonePeService
{
    protected function tokenUrl(): string
    {
        return config('phonepe.token_url');
    }

    protected function createOrderUrl(): string
    {
        return config('phonepe.create_order_url');
    }

    /**
     * Fetch OAuth token (production SDK flow)
     *
     * @return string access_token
     * @throws Exception
     */
    public function fetchAuthToken()
    {

        $resp = Http::asForm()->post($this->tokenUrl(), [
            'client_id' => config('phonepe.client_id'),
            'client_secret' => config('phonepe.client_secret'),
            'grant_type' => 'client_credentials',
        ]);
        
        if ($resp->failed()) {
            throw new \Exception('PhonePe token error: ' . $resp->body());
        }

        return $resp->json('access_token');
    }

    public function createOrder(string $merchantOrderId, int $amountPaise)
    {
        // get access token
        $token = $this->fetchAuthToken();

        // request body according to PhonePe SDK docs
        $body = [
            'merchantOrderId' => $merchantOrderId,
            'amount' => $amountPaise,
            'paymentFlow' => ['type' => 'PG_CHECKOUT'],
            'merchantUserId' => 'android_user'
        ];

        Log::info('PhonePe: createOrder request', ['url' => $this->createOrderUrl(), 'merchantOrderId' => $merchantOrderId, 'amountPaise' => $amountPaise]);

        $resp = Http::withHeaders([
            'Authorization' => 'O-Bearer ' . $token,
            'Content-Type' => 'application/json'
        ])->post($this->createOrderUrl(), $body);

        // Debug log response (trim in production)
        Log::debug('PhonePe createOrder response', ['status' => $resp->status(), 'body' => $resp->body()]);

        if ($resp->failed()) {
            // include HTTP status and body for easier debugging
            throw new Exception('PhonePe create order failed: ' . $resp->body());
        }

        return $resp->json();
    }
}
