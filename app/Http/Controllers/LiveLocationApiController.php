<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LiveLocation;
use App\Models\Device;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LiveLocationApiController extends Controller
{


    public function getLatestLocationWithStatusCount($terminalId)
    {
        $user = Auth::user();

        // auth check
        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $terminalId)
            ->first();
        if (! $isUserDevice) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access or device not found.'], 403);
        }

        // latest overall location (could be old)
        $location = LiveLocation::where('device_id', $terminalId)
            ->orderBy('id', 'desc')
            ->first();

        if (! $location) {
            return response()->json(['success' => false, 'message' => 'No location data found for this terminal ID.'], 404);
        }

        // --- determine "display" status: mark offline if last seen too old ---
        $lastSeen = Carbon::parse($location->created_at); // created_at is DB timestamp (preserve timezone)
        $now = Carbon::now();

        // threshold for ONLINE -> OFFLINE decision (minutes). adjust as needed.
        $offlineThresholdMinutes = 10;

        // If last seen is before today start (IST) we'll still show last seen info, but display status offline
        // Compute today's start/end in Asia/Kolkata then convert to UTC for DB-safe queries:
        $tz = 'Asia/Kolkata';
        $startOfDayUtc = Carbon::now($tz)->startOfDay()->setTimezone('UTC');
        $endOfDayUtc   = Carbon::now($tz)->endOfDay()->setTimezone('UTC');

        // default display values from DB
        $displayStatus = strtolower($location->status);
        
        if ($displayStatus === 'moving') {
            $displaySpeed = (int) $location->speed;
        } else {
            $displaySpeed = 0;
        }

        // if last seen older than threshold -> override display to offline
        if ($now->diffInMinutes($lastSeen) > $offlineThresholdMinutes) {
            $displayStatus = 'offline';
            $displaySpeed = 0;
        }

        // battery mapping: handle both scale (0-6) and percent (0-100)
        $rawBattery = $location->battery_level;
        $batteryLevel = is_numeric($rawBattery) ? (float)$rawBattery : 0;
        if ($batteryLevel <= 6) { // device reports 0..6 scale
            $percentageMap = [0 => 0, 1 => 15, 2 => 30, 3 => 50, 4 => 70, 5 => 85, 6 => 100];
            $batteryDisplay = ($percentageMap[(int)$batteryLevel] ?? 0) . '%';
            $batteryStatus = [
                0 => 'No Power',
                1 => 'Extremely Low',
                2 => 'Very Low',
                3 => 'Low',
                4 => 'Medium',
                5 => 'High',
                6 => 'Very High'
            ][$batteryLevel] ?? 'Unknown';
        } else { // assume direct percent
            $batteryDisplay = min(100, max(0, round($batteryLevel))) . '%';
            $batteryStatus = $batteryLevel >= 80 ? 'Very High' : ($batteryLevel >= 50 ? 'Medium' : 'Low');
        }

        // --- Fetch statuses for TODAY in IST window (use UTC boundary for DB) ---
        $statuses = LiveLocation::where('device_id', $terminalId)
            ->whereBetween('created_at', [$startOfDayUtc, $endOfDayUtc])
            ->orderBy('created_at', 'asc') // chronological for collapse logic
            ->pluck('status')
            ->toArray();

        // collapse consecutive same statuses
        $compact = [];
        $prev = null;
        foreach ($statuses as $s) {
            $s = strtolower(trim($s));
            if ($s === '') continue;
            if ($s !== $prev) {
                $compact[] = $s;
                $prev = $s;
            }
        }
        $countsCollapsed = array_count_values($compact);

        $allStatuses = ['idle', 'moving', 'parked', 'offline'];
        $statusCount = [];
        foreach ($allStatuses as $st) {
            $statusCount[$st] = $countsCollapsed[$st] ?? 0;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'latest_location' => [
                    'device_id' => $location->device_id,
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'speed' => $displaySpeed,
                    'status' => $displayStatus,
                    'timestamp' => (string) $location->created_at,
                    'battery_level' => $location->battery_level,
                    'battery_display' => $batteryDisplay,
                    'battery_status' => $batteryStatus,
                    'last_seen_minutes_ago' => $now->diffInMinutes($lastSeen)
                ],
                'status_count' => $statusCount
            ]
        ]);
    }
    public function getLatestLocationsForUser()
    {
        $user = Auth::user();


        $devices = Device::with('latestLocation')
            ->where('user_id', $user->id)
            ->get();

        $now = Carbon::now();
        $offlineLimit = 10;

        // Counters
        $running = 0;
        $idle = 0;
        $parked = 0;
        $offline = 0;

        $data = [];

        foreach ($devices as $device) {

            $loc = $device->latestLocation;
             $name = $device->device_name; 


            // No location means "offline" or "no_data"
            if (!$loc) {
                $offline++;
                $data[] = [
                    'device_id' => $device->device_id,
                    'device_name' => $device->name,
                    'latitude' => null,
                    'longitude' => null,
                    'speed' => 0,
                    'status' => 'no_data',
                    'timestamp' => null,
                    'last_seen_minutes_ago' => null
                ];
                continue;
            }

            // Last seen minutes
            $lastSeen = Carbon::parse($loc->created_at);
            $mins = $now->diffInMinutes($lastSeen);

            // Base status from database
            $status = strtolower($loc->status);
            $speed  = ($status === 'moving') ? (int)$loc->speed : 0;

            // If device inactive for long time ? offline
            if ($mins > $offlineLimit) {
                $status = 'offline';
                $speed = 0;
            }

            // Update counters
            if ($status === 'moving') {
                $running++;
            } elseif ($status === 'idle') {
                $idle++;
            } elseif ($status === 'parked' || $status === 'stop' || $status === 'stopped') {
                $parked++;
            } elseif ($status === 'offline') {
                $offline++;
            }

            // Add device to final response
            $data[] = [

                'device_id' => $loc->device_id,
                'device_name' => $name,
                'latitude' => $loc->latitude,
                'longitude' => $loc->longitude,
                'speed' => $speed,
                'status' => $status,
                'timestamp' => $loc->created_at,
                'last_seen_minutes_ago' => $mins
            ];
        }

        return response()->json([
            'success' => true,
            'user_id' => $user->id,
            'username' => $user->userName ?? $user->name,
            'name' => $user->name,
            'total_devices' => count($data),

            // ?? STATUS SUMMARY
            'running_count' => $running,
            'idle_count' => $idle,
            'parked_count' => $parked,
            'offline_count' => $offline,

            'data' => $data
        ]);
    }


    
 public function DeviceAnalytics(Request $request)
{
    $request->validate([
        'device_id' => 'required|string',
        'range'     => 'nullable|in:today,week,month'
    ]);

    $terminalId = $request->device_id;
    $range      = $request->range ?? 'today';
    $user       = Auth::user();
    $tz         = 'Asia/Kolkata';

    // ?? Authorization
    if (!Device::where('user_id', $user->id)->where('device_id', $terminalId)->exists()) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized device'
        ], 403);
    }

    // ?? Date Range (IST ? UTC)
    if ($range === 'today') {
        $start = Carbon::now($tz)->startOfDay()->setTimezone('UTC');
        $end   = Carbon::now($tz)->endOfDay()->setTimezone('UTC');
    } elseif ($range === 'week') {
        $start = Carbon::now($tz)->startOfWeek()->setTimezone('UTC');
        $end   = Carbon::now($tz)->endOfWeek()->setTimezone('UTC');
    } else {
        $start = Carbon::now($tz)->startOfMonth()->setTimezone('UTC');
        $end   = Carbon::now($tz)->endOfMonth()->setTimezone('UTC');
    }

    // =====================================================
    // ? DISTANCE (NO CHANGE � CORRECT)
    // =====================================================

    $totalDistance = 0;

    if ($range === 'today') {

        $locations = LiveLocation::where('device_id', $terminalId)
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get(['latitude', 'longitude']);

        for ($i = 1; $i < $locations->count(); $i++) {
            $prev = $locations[$i - 1];
            $curr = $locations[$i];

            if (
                $prev->latitude == $curr->latitude &&
                $prev->longitude == $curr->longitude
            ) {
                continue;
            }

            $totalDistance += $this->haversine(
                $prev->latitude,
                $prev->longitude,
                $curr->latitude,
                $curr->longitude
            );
        }

    } else {

        $totalDistance = LiveLocation::where('device_id', $terminalId)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'moving')
            ->where('speed', '>=', 3)
            ->sum('distance');
    }

    // =====================================================
    // ? ACTIVITY TIME (FIXED LOGIC)
    // =====================================================

    $locations = LiveLocation::where('device_id', $terminalId)
        ->whereBetween('created_at', [$start, $end])
        ->orderBy('created_at')
        ->get(['status', 'speed', 'created_at']);

    $statusDurations = [
        'moving' => 0,
        'idle'   => 0,
        'parked' => 0
    ];

    for ($i = 0; $i < $locations->count() - 1; $i++) {

        $status = strtolower($locations[$i]->status);
        if (!isset($statusDurations[$status])) continue;

        $curr = Carbon::parse($locations[$i]->created_at);
        $next = Carbon::parse($locations[$i + 1]->created_at);

        $diff = $curr->diffInMinutes($next);

        // ?? invalid / corrupted gaps
        if ($diff <= 0) continue;

        if ($status === 'moving' && $locations[$i]->speed >= 3) {
            // ?? Moving ? max 30 min
            $statusDurations['moving'] += min($diff, 30);
        } elseif ($status === 'idle') {
            // ? Idle ? max 60 min
            $statusDurations['idle'] += min($diff, 60);
        } elseif ($status === 'parked') {
            // ??? Parked ? max 60 min
            $statusDurations['parked'] += min($diff, 60);
        }
    }

    $runningMin = $statusDurations['moving'];
    $stoppedMin = $statusDurations['idle'];
    $parkedMin  = $statusDurations['parked'];

    $totalActivityMinutes = $runningMin + $stoppedMin + $parkedMin;

    // =====================================================
    // ?? RESPONSE
    // =====================================================

    return response()->json([
        'success' => true,
        'range'   => $range,
        'data'    => [
            'total_distance_km' => round($totalDistance, 2),

            'total_activity_minutes' => $totalActivityMinutes,
            'total_activity_formatted' =>
                $totalActivityMinutes < 60
                    ? $totalActivityMinutes . ' min'
                    : round($totalActivityMinutes / 60, 2) . ' hr',

            'running' => [
                'minutes' => $runningMin,
                'hours'   => round($runningMin / 60, 2),
                'percent' => $totalActivityMinutes
                    ? round($runningMin * 100 / $totalActivityMinutes)
                    : 0
            ],
            'stopped' => [
                'minutes' => $stoppedMin,
                'hours'   => round($stoppedMin / 60, 2),
                'percent' => $totalActivityMinutes
                    ? round($stoppedMin * 100 / $totalActivityMinutes)
                    : 0
            ],
            'parked' => [
                'minutes' => $parkedMin,
                'hours'   => round($parkedMin / 60, 2),
                'percent' => $totalActivityMinutes
                    ? round($parkedMin * 100 / $totalActivityMinutes)
                    : 0
            ]
        ]
    ]);
}



private function haversine($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);

    return $earthRadius * 2 * atan2(sqrt($a), sqrt(1-$a));
}




    

   
    // for fleet  
     public function getLatestLocation($terminalId)
    {
        // ? FIXED: Query using the $terminalId string, not the $isUserDevice object.
        $location = LiveLocation::where('device_id', $terminalId)
            ->orderBy('id', 'desc')
            ->first();

        if (!$location) {
            return response()->json([
                'success' => false,
                'message' => 'No location data found for this terminal ID.'
            ], 404);
        }
       
    $displayStatus = strtolower($location->status);

        if ($displayStatus === 'moving') {
            $displaySpeed = (int) $location->speed;
        } else {
            $displaySpeed = 0;
        }

     

        // Battery level mapping
        $statusMap = [
            0 => 'No Power',
            1 => 'Extremely Low',
            2 => 'Very Low',
            3 => 'Low',
            4 => 'Medium',
            5 => 'High',
            6 => 'Very High'
        ];
        $batteryStatus = $statusMap[$location->battery_level] ?? 'Unknown';

        // Battery percentage mapping
        $percentageMap = [
            0 => 0,
            1 => 15,
            2 => 30,
            3 => 50,
            4 => 70,
            5 => 85,
            6 => 100
        ];
        $batteryDisplay = ($percentageMap[$location->battery_level] ?? 0) . '%';

       $totalDistance = LiveLocation::where('device_id', $terminalId)
        ->sum('distance');

        // Fetch today's status history
        $statuses = LiveLocation::where('device_id', $terminalId)
            ->whereDate('created_at', Carbon::today('Asia/Kolkata'))
            ->orderBy('id', 'desc')
            ->pluck('status')
            ->toArray();

        // Count unique status transitions
        $compactStatuses = [];
        $prev = null;
        foreach ($statuses as $status) {
            $status = strtolower($status);
            if ($status !== $prev) {
                $compactStatuses[] = $status;
                $prev = $status;
            }
        }
        $counts = array_count_values($compactStatuses);

        // Prepare final count, ensuring all statuses are present
        $allStatuses = ['idle', 'moving', 'parked', 'offline'];
        $statusCount = [];
        foreach ($allStatuses as $status) {
            $statusCount[$status] = $counts[$status] ?? 0;
        }

        // Final response
        return response()->json([
            'success' => true,
            'data' => [
                'latest_location' => [
                    'device_id' => $location->device_id,
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'speed' => $displaySpeed,
                    'status' =>  $displayStatus,
                    'timestamp' => $location->created_at,
                    'battery_level' => $location->battery_level,
                    'battery_display' => $batteryDisplay,
                    'battery_status' => $batteryStatus,
                    'totalDistance' => round($totalDistance, 2),

                ],
                'status_count' => $statusCount
            ]
        ]);
    }


    public function getStatusPointsToday($terminalId)
    {
        $user = Auth::user();

        // Authorization: ensure the device belongs to the authenticated user
        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $terminalId)
            ->first();

        if (!$isUserDevice) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access or device not found.'
            ], 403);
        }

        // --- FIX: compute today's start/end in Asia/Kolkata then convert to UTC for DB comparison ---
        $tz = 'Asia/Kolkata';
        $start = \Carbon\Carbon::now($tz)->startOfDay()->setTimezone('UTC');
        $end   = \Carbon\Carbon::now($tz)->endOfDay()->setTimezone('UTC');
        // -------------------------------------------------------------------------------

        // Fetch records for today (ordered chronologically)
        $records = LiveLocation::where('device_id', $terminalId)
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('id', 'asc')
            ->get(['latitude', 'longitude', 'speed', 'status', 'created_at']);

        if ($records->isEmpty()) {
            // Ensure common statuses are present even if zero
            $emptySummary = [
                'idle'    => ['count' => 0, 'points' => []],
                'moving'  => ['count' => 0, 'points' => []],
                'parked'  => ['count' => 0, 'points' => []],
                'offline' => ['count' => 0, 'points' => []],
            ];

            return response()->json([
                'success' => true,
                'terminal_id' => $terminalId,
                'total' => 0,
                'status_summary' => $emptySummary
            ]);
        }

        // Group by status (lowercased), collect points
        $summary = [];
        foreach ($records as $r) {
            $status = strtolower(trim($r->status ?? 'unknown'));

            if (!isset($summary[$status])) {
                $summary[$status] = [
                    'count' => 0,
                    'points' => []
                ];
            }

            $summary[$status]['count'] += 1;
            $summary[$status]['points'][] = [
                'latitude'   => (string) $r->latitude,
                'longitude'  => (string) $r->longitude,
                'speed'      => (string) $r->speed,
                'created_at' => (string) $r->created_at
            ];
        }

        // Ensure common statuses exist (so frontend can rely on keys)
        $allStatuses = ['idle', 'moving', 'parked', 'offline'];
        foreach ($allStatuses as $s) {
            if (!isset($summary[$s])) {
                $summary[$s] = ['count' => 0, 'points' => []];
            }
        }

        return response()->json([
            'success' => true,
            'terminal_id' => $terminalId,
            'total' => $records->count(),
            'status_summary' => $summary
        ]);
    }


    public function getDeviceHistory($terminalId)
    {
        $user = Auth::user();

        // ✅ FIXED: Use first() for consistency and correct auth check.
        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $terminalId)
            ->first();

        // ✅ FIXED: Authorization logic is now correct.
        if (!$isUserDevice) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access or device not found.'
            ], 403);
        }

        // Fetch today's logs
        $logs = LiveLocation::where('device_id', $terminalId)
            ->whereDate('created_at', Carbon::today('Asia/Kolkata'))
            ->orderBy('created_at', 'asc')
            ->get(['status', 'latitude', 'longitude', 'created_at']);

        $result = [];
        $allowedStatuses = ['idle', 'moving', 'parked', 'offline'];
        $statusCounts = array_fill_keys($allowedStatuses, 0);
        $previousStatus = null;

        for ($i = 0; $i < count($logs); $i++) {
            $currentLog = $logs[$i];
            $currentStatusKey = strtolower(trim($currentLog->status));

            if (!in_array($currentStatusKey, $allowedStatuses, true) || $currentStatusKey === $previousStatus) {
                continue;
            }

            $statusCounts[$currentStatusKey]++;

            $result[] = [
                'status' => ucfirst($currentStatusKey),
                'latitude' => $currentLog->latitude,
                'longitude' => $currentLog->longitude,
                'timestamp' => Carbon::parse($currentLog->created_at)->toDateTimeString(),
            ];

            $previousStatus = $currentStatusKey;
        }

        return response()->json([
            'success' => true,
            'status_counts' => $statusCounts,
            'data' => $result
        ]);
    }

    public function getStatusDetails($terminalId)
    {
        $user = Auth::user();

        $isUserDevice = Device::where('user_id', $user->id)
            ->where('device_id', $terminalId)
            ->first();

        if (!$isUserDevice) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access or device not found.'
            ], 403);
        }

        $locations = LiveLocation::where('device_id', $terminalId)
            ->whereDate('created_at', Carbon::today('Asia/Kolkata'))
            ->orderBy('created_at', 'asc')
            ->get();

        if ($locations->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No status data found for this terminal ID today.'
            ], 404);
        }

        $sessions = [];
        $currentSession = null;

        foreach ($locations as $location) {
            $status = strtolower($location->status);

            if (!$currentSession) {
                // start first session
                $currentSession = [
                    'status' => $status,
                    'start_time' => $location->created_at,
                    'end_time' => $location->created_at,
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                ];
            } elseif ($currentSession['status'] === $status) {
                $currentSession['end_time'] = $location->created_at;
                $currentSession['latitude'] = $location->latitude;
                $currentSession['longitude'] = $location->longitude;
            } else {
                $start = Carbon::parse($currentSession['start_time']);
                $end = Carbon::parse($currentSession['end_time']);
                $currentSession['duration_minutes'] = $start->diffInMinutes($end);

                $sessions[] = $currentSession;

                $currentSession = [
                    'status' => $status,
                    'start_time' => $location->created_at,
                    'end_time' => $location->created_at,
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                ];
            }
        }

        if ($currentSession) {
            $start = Carbon::parse($currentSession['start_time']);
            $end = Carbon::parse($currentSession['end_time']);
            $currentSession['duration_minutes'] = $start->diffInMinutes($end);

            $sessions[] = $currentSession;
        }


        $statusCount = array_count_values(array_column($sessions, 'status'));

        $allStatuses = ['idle', 'moving', 'parked', 'offline'];
        foreach ($allStatuses as $s) {
            $statusCount[$s] = $statusCount[$s] ?? 0;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'status_count' => $statusCount,
                'sessions' => $sessions
            ]
        ]);
    }
}
