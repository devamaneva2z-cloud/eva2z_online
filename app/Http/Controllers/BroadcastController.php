<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserDevice;
use App\Models\Device;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

class BroadcastController extends Controller
{
    public function sendBroadcast(Request $request)
    {
        $request->validate([
            'type'        => 'required|in:guest,registered_no_device,registered_with_device,all',
            'title'       => 'required|string|max:255',
            'body'        => 'required|string|max:1000',
            'batch_size'  => 'nullable|integer|min:1|max:1000',
            'offset'      => 'nullable|integer|min:0',
        ]);

        $batchSize = $request->batch_size ?? 500; // default 500
        $offset = $request->offset ?? 0;

        $firebase = app(FirebaseService::class);
        $tokensQuery = UserDevice::query();

        // ? Filter tokens based on type
        switch ($request->type) {
            case 'guest':
                $tokensQuery->whereNull('user_id')->whereNull('device_uuid');
                break;


            case 'registered_no_device':
                $userIdsWithDevice = Device::pluck('user_id')->unique()->toArray();
                $tokensQuery->whereNotNull('user_id')
                    ->whereNull('device_uuid')
                    ->whereNotIn('user_id', $userIdsWithDevice);
                break;

            case 'registered_with_device':
                $userIdsWithDevice = Device::pluck('user_id')->unique()->toArray();
                $tokensQuery->whereNotNull('user_id')
                    ->whereIn('user_id', $userIdsWithDevice);
                break;

            case 'all':
                break;
        }

        // ? Paginated batch
        $tokens = $tokensQuery
            ->skip($offset)
            ->take($batchSize)
            ->pluck('fcm_token')
            ->filter() // remove nulls
            ->toArray();

        if (empty($tokens)) {
            return response()->json([
                'success' => false,
                'message' => 'No more users found for this batch.',
                'current_offset' => $offset,
                'next_offset' => null,
            ]);
        }

        // ? Send notification
        try {
            $result = $firebase->sendToMany($tokens, $request->title, $request->body);
            $sentCount = count($tokens);
        } catch (\Exception $e) {
            Log::error('Broadcast failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to send notifications.',
                'error'   => $e->getMessage(),
            ], 500);
        }

        // ? Response with next offset
        $nextOffset = $offset + $batchSize;

        return response()->json([
            'success'       => true,
            'type'          => $request->type,
            'sent_count'    => $sentCount,
            'batch_size'    => $batchSize,
            'current_offset' => $offset,
            'next_offset'   => $nextOffset,
            'message'       => 'Batch broadcast sent successfully.',
        ]);
    }
}
