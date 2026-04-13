<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class SpringVerifyService
{
    private string $apiBaseUrl;
    private string $webhookBaseUrl;
    private string $token;

    public function __construct()
    {
        $this->apiBaseUrl     = 'https://api-sa.in.springverify.com';
        $this->webhookBaseUrl = 'https://webhook.in.springverify.com';
        $this->token          = config('springverify.token');

        if (!$this->token) {
            throw new Exception('SpringVerify token missing');
        }
    }

    private function client()
    {
        return Http::withToken($this->token)
            ->acceptJson()
            ->contentType('application/json');
    }

    /**
     * 0?? Get Packages
     */
    public function getPackages()
    {
        return $this->client()->get(
            $this->apiBaseUrl . '/external/v1/candidate/packages'
        );
    }

    /**
     * 1?? Add Candidate
     */
    public function addCandidate(array $payload)
    {
        // dd($this->client());
        return $this->client()->post(
            $this->apiBaseUrl . '/external/v1/candidate/add',
            $payload
        );
    }

    /**
     * 2?? Submit BGV (Webhook)
     */
    public function submitBGV(array $payload)
    {
        return $this->client()->post(
            $this->webhookBaseUrl . '/submit_bgv',
            $payload
        );

    }

    /**
     * 3?? Get Candidate Details
     */
    public function getCandidateDetails(int $candidateId)
    {
        return $this->client()->get(
            $this->apiBaseUrl . '/external/v1/candidate/details',
            [
                'candidate_id' => $candidateId,
                'include_check_details' => 1
            ]
        );
    }
}
