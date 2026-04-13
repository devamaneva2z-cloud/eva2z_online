<?php

namespace App\Http\Controllers;

use App\Services\SpringVerifyService;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use App\Models\BgvCandidate;
use Illuminate\Http\JsonResponse;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Facades\DB;

class SpringVerifyController extends Controller
{
    /**
     * 1?? Get available BGV packages
     */
    public function packages(SpringVerifyService $service)
    {
        $res = $service->getPackages();

        if ($res->failed()) {
            return response()->json([
                'status' => 'error',
                'error'  => $res->json()
            ], $res->status());
        }

        return response()->json([
            'status'   => 'success',
            'packages' => $res->json()
        ]);
    }

    /**
     * 2?? Add Candidate + Assign Package
     */
    public function addCandidate(Request $request, SpringVerifyService $service)
    {
        
        $payload = $request->validate([
            'candidate.name'        => 'required|string',
            'candidate.email'       => 'nullable|email',
            'candidate.phone'       => 'required|string',
            'candidate.employee_id' => 'required|string',
            'candidate.is_consent_undertaking_letter' => 'required|boolean',
            'candidate.category_id' => 'required|integer',
            'candidate.invite'      => 'required|boolean',

            'package.package_id'    => 'required|integer',
            'package.subtype_id'    => 'required|integer',
        ]);

        $res = $service->addCandidate($payload);

        if ($res->failed()) {
            return response()->json([
                'status' => 'error',
                'error'  => $res->json()
            ], $res->status());
        }

        return response()->json([
            'status' => 'success',
            'data'   => $res->json()
        ]);
    }

    /**
     * 3?? Submit BGV (Webhook – no response body expected)
     */
    public function submitBGV(Request $request, SpringVerifyService $service)
    {

        $user = auth()->user();
        $userId = $user->id;
        $payload = $request->validate([
            'integrationName' => 'required|in:SUBMIT_BGV',
            'candidate_id'    => 'required|integer',
            'background_check_details' => 'required|array',
        ]);


        $candidateName = $payload['background_check_details']['candidate_details']['full_name'] ?? null;
        BgvCandidate::create([
            'user_id'        => $userId, // ? store user_id
            'candidate_id'   => $payload['candidate_id'],
            'candidate_name' =>  $candidateName,
            'status'         => 'In progress',
        ]);

        $res = $service->submitBGV($payload);

        if ($res->failed()) {
            return response()->json([
                'status' => 'error',
                'error'  => $res->json()
            ], $res->status());
        }

        return response()->json([
            'status'       => 'success',
            'message'      => 'BGV submitted successfully. Status will be updated by SpringVerify.',
            'candidate_id' => $payload['candidate_id']
        ]);
    }

    /**
     * 4?? Get Candidate Status / Details
     */
    public function details(int $candidateId, SpringVerifyService $service)
    {
        $res = $service->getCandidateDetails($candidateId);

        if ($res->failed()) {
            return response()->json([
                'status' => 'error',
                'error'  => $res->json()
            ], $res->status());
        }

        return response()->json([
            'status' => 'success',
            'data'   => $res->json()
        ]);
    }
     public function bulkCheckPending(SpringVerifyService $service)
    {
        $pendingCandidates = BgvCandidate::where('status', 'In progress')->get();

        if ($pendingCandidates->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'No pending candidates'
            ]);
        }

        $updated = [];
        $checked = 0;

        foreach ($pendingCandidates as $candidate) {
        
            $checked++;
               
            $res = $service->getCandidateDetails($candidate->candidate_id);
            
            $data = $res->json();

            $newStatus = $data['data']['overall_status'];
              
            if ($newStatus && $newStatus != $candidate->status) {

                // ? Update candidate
                $candidate->update([
                    'status'   => $newStatus,
                    'response' => $data
                ]);

                // ? Get user_id
                $userId = $candidate->user_id;

                // ? Get FCM tokens
                $tokens = UserDevice::where('user_id', $userId)
                    ->whereNotNull('fcm_token')
                    ->pluck('fcm_token')
                    ->toArray();

                // ? Send notification (optional)
                  if (!empty($tokens)) {
                    app(FirebaseService::class)->sendToMany(
                        $tokens,
                        'BGV Status Updated', // ? title (string)
                        "Your verification status is now: {$newStatus}", // ? body (string)
                        [
                            'candidate_id' => (string) $candidate->candidate_id,
                            'status'       => $newStatus
                        ]
                    );
                }
                $updated[] = $candidate->candidate_id;
            }
        }

        return response()->json([
            'status'  => 'success',
            'checked' => $checked,
            'updated' => $updated
        ]);
    }
}
