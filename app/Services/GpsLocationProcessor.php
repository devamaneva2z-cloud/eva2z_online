<?php

namespace App\Services;

use Workerman\Worker;
use DateTime;
use DateTimeZone;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Events\Dispatcher;
use Illuminate\Container\Container;
use App\Models\LiveLocation;
use App\Models\AlarmLog;
use Workerman\Timer;
use App\Models\Geofence;
use App\Models\Device;
use Predis\Client as RedisClient;

class GpsLocationProcessor
{
    const START_BIT = "7878";
    const END_BIT = "0d0a";
    const LOGIN_PROTOCOL = "01";
    const LOCATION_PROTOCOL = "12";  // ? FIXED: Should be "12" not "22"
    const ALARM_PROTOCOL = "16";     // ? FIXED: Should be "16" not "26"
    const HEARTBEAT_PROTOCOL = "13";
    const INITIALIZATION_PROTOCOL = "80";

    private $tcpWorker;
    private $lastLocation = [];

    public function __construct()
    {
        $capsule = new DB;
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'evatoz_gps_server',
            'username' => 'evatoz_user',
            'password' => 'Fleeta2z@12345$abc!',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => false,
            'engine' => null,
        ]);

        $capsule->setAsGlobal();
        $capsule->setEventDispatcher(new Dispatcher(new Container));
        $capsule->bootEloquent();

        try {
            DB::connection()->getPdo();
            $this->logMessage('INFO', 'demo.log', "Connected to database successfully!\n");
        } catch (\Exception $e) {
            echo "Database connection error: " . $e->getMessage() . "\n";
        }

        $this->tcpWorker = new Worker("tcp://167.71.224.19:65003");
        $this->tcpWorker->name = 'GPS Data TCP Server';

        $this->tcpWorker->onWorkerStart = function () {
            Timer::add(1, function () {
                $redis = new \Predis\Client();
                while ($command = $redis->lpop('gps_commands')) {
                    $data = json_decode($command, true);
                    $terminalId = $data['terminalId'];
                    $commandType = $data['command'];

                    $connection = $this->getConnectionByTerminalId($terminalId);
                    if ($connection) {
                        if ($commandType === 'cut') {
                            $this->cutOil($connection, $terminalId);
                        } elseif ($commandType === 'restore') {
                            $this->restoreOil($connection, $terminalId);
                        }
                    } else {
                        $this->logMessage('ERROR', 'command_dispatch.log', "No connection found for terminalId: $terminalId");
                    }
                }
            });

            Timer::add(300, function () { // 300 seconds = 5 minutes
                $this->checkOfflineDevices();
            });
        };

        $this->tcpWorker->onMessage = function ($connection, $data) {
            print ("type ...........  $data\n");
            $hexData = bin2hex($data);
            $receivedLength = strlen($hexData) / 2;

            $this->logMessage('INFO', 'demo.log', "Received ($receivedLength bytes): $hexData");
            $this->logMessage('INFO', 'device_response.log', "Device Response: $hexData");

            // FIXED: Proper packet validation
            if (!$this->validatePacket($hexData)) {
                $this->logMessage('ERROR', 'packet_validation.log', "Invalid packet: $hexData");
                return;
            }

            $startBit = substr($hexData, 0, 4);
            if ($startBit === '7979') {
                $this->handleInformationTransferPacket($connection, $hexData);
                return; // Stop processing after handling
            }

            // Keep existing validation for 7878 packets
            if (!$this->validatePacket($hexData)) {
                $this->logMessage('ERROR', 'packet_validation.log', "Invalid packet: $hexData");
                return;
            }

            $protocolNumber = substr($hexData, 6, 2);
            $this->logMessage("INFO", "demo.log", "Protocol number $protocolNumber");

            // FIXED: Extract serial number from correct position
            $packetLength = hexdec(substr($hexData, 4, 2));
            $serialNumberPos = 4 + ($packetLength * 2) - 8; // Position before CRC
            $serialNumber = substr($hexData, $serialNumberPos, 4);
            $this->logMessage('INFO', 'demo.log', "SerialNumber : $serialNumber");

            switch ($protocolNumber) {
                case self::LOGIN_PROTOCOL:
                    $this->handleLoginPacket($connection, $hexData, $serialNumber);
                    break;

                case self::LOCATION_PROTOCOL:
                case "22":
                    $this->handleLocationPacket($connection, $hexData, $serialNumber);
                    break;

                case self::ALARM_PROTOCOL:
                case "26":
                    $this->handleAlarmPacket($connection, $hexData, $serialNumber);
                    break;

                case self::HEARTBEAT_PROTOCOL:
                    $this->handleHeartbeatPacket($connection, $hexData, $serialNumber);
                    break;

                default:
                    $this->logMessage('ERROR', 'protocol_execution.log', "Unknown Protocol: $protocolNumber, HEX: $hexData");
                    break;
            }
        };
    }

    // FIXED: Proper packet validation
    protected function validatePacket($hexData)
    {
        if (strlen($hexData) < 20)
            return false; // Minimum packet size

        if (substr($hexData, 0, 4) !== self::START_BIT)
            return false;

        $packetLength = hexdec(substr($hexData, 4, 2));
        $expectedTotalLength = ($packetLength + 5) * 2; // +5 for start(2) + length(1) + stop(2)

        if (strlen($hexData) < $expectedTotalLength)
            return false;

        $endBitPos = $expectedTotalLength - 4;
        if (substr($hexData, $endBitPos, 4) !== self::END_BIT)
            return false;

        return true;
    }

    // ADD THIS NEW FUNCTION to the class
    protected function handleInformationTransferPacket($connection, $hexData)
    {
        // This packet type is for non-location data, like external battery voltage.
        // For now, we will just log it to stop the error and delay.
        // NOTE: The protocol document says "no response is required", but the device's
        // behavior (disconnecting) suggests it expects an acknowledgment.
        // We will not send a response unless the delay issue persists.

        $this->logMessage('INFO', 'info_transfer.log', "Received Information Transfer Packet: $hexData");

        // According to the protocol (page 34), no response is required.
        // If delays continue, it means the device DOES need an ACK. In that case,
        // you would add a response here.
    }

    // FIXED: Proper login packet handling
    protected function handleLoginPacket($connection, $hexData, $serialNumber)
    {
        // Extract terminal ID (8 bytes after protocol number)
        $terminalId = substr($hexData, 8, 16);
        $this->logMessage('INFO', 'demo.log', "Login from Terminal ID: $terminalId");

        $connection->terminalId = $terminalId;

        $response = $this->createResponsePacket(self::LOGIN_PROTOCOL, $serialNumber);
        if ($response) {
            $connection->send($response);
            $this->logMessage('INFO', 'demo.log', "Login response sent");
        }
    }

    // FIXED: Completely rewritten location packet handler with correct offsets
    protected function handleLocationPacket($connection, $hexData, $serialNumber)
    {
        if (!isset($connection->terminalId)) {
            $this->logMessage('ERROR', 'terminal_error.log', "No terminalId on connection");
            return;
        }
        $terminalId = $connection->terminalId;

        try {
            $device = DB::table('devices')->where('device_id', $terminalId)->first();


            if (!$device) {
                $this->logMessage('ERROR', 'device_not_found.log', "Device not found for Terminal ID: $terminalId");
                return;
            }
        } catch (\Throwable $e) {
            $this->logMessage(
                'ERROR',
                'device_exception.log',
                "Exception for Terminal ID {$terminalId} | {$e->getMessage()}"
            );
        }
        // FIXED: Correct hex offsets according to G18 2G protocol specification
        $dateTimeHex = substr($hexData, 8, 12);   // 6 bytes after protocol number
        $gpsInfoHex = substr($hexData, 20, 2);    // GPS info & satellite count
        $latitudeHex = substr($hexData, 22, 8);   // 4 bytes latitude
        $longitudeHex = substr($hexData, 30, 8);  // 4 bytes longitude  
        $speedHex = substr($hexData, 38, 2);      // 1 byte speed
        $courseStatusHex = substr($hexData, 40, 4); // 2 bytes course & status

        // LBS Information starts after Course/Status
        $mccHex = substr($hexData, 44, 4);        // 2 bytes MCC
        $mncHex = substr($hexData, 48, 2);        // 1 byte MNC
        $lacHex = substr($hexData, 50, 4);        // 2 bytes LAC
        $cellIdHex = substr($hexData, 54, 6);     // 3 bytes Cell ID

        // FIXED: Proper date/time decoding
        $utcTime = $this->decodeDateTime($dateTimeHex);
        $istTime = $this->convertToIST($utcTime);

        // FIXED: Proper coordinate decoding
        $latitude = $this->decodeCoordinates($latitudeHex);
        $longitude = $this->decodeCoordinates($longitudeHex);

        // FIXED: Proper speed decoding (direct conversion from hex)
        $speed = hexdec($speedHex);

        // FIXED: Proper status decoding from Course/Status bytes
        $courseStatusValue = hexdec($courseStatusHex);
        $course = $courseStatusValue & 0x03FF; // Lower 10 bits for course (0-1023)
        $statusByte = ($courseStatusValue >> 10) & 0x3F; // Upper 6 bits for status

        // FIXED: ACC status from bit 7 of first status byte
        $accOn = (bool) (($courseStatusValue >> 15) & 1); // Bit 0 for ACC status
        $gpsPositioned = (bool) (($courseStatusValue >> 12) & 1); // Bit 12 for GPS positioning
        $isWest = (bool) (($courseStatusValue >> 11) & 1);        // Bit 11 for Longitude (0=E, 1=W)
        $isNorth = (bool) (($courseStatusValue >> 10) & 1);       // Bit 10 for Latitude (1=N, 0=S)

        // Apply coordinate signs based on status bits
        if ($isWest)
            $longitude = -$longitude;
        if (!$isNorth)
            $latitude = -$latitude;

        // FIXED: GPS info byte parsing
        $gpsInfoValue = hexdec($gpsInfoHex);
        // $gpsLength = ($gpsInfoValue >> 4) & 0x0F; // Upper 4 bits
        $satelliteCount = $gpsInfoValue & 0x0F;   // Lower 4 bits

        // FIXED: Corrected Device Status Logic
        $prevStatus = $this->getLastStatus($terminalId);
        $deviceStatus = 'offline'; // Default status

        if ($gpsPositioned) {
            if ($speed > 5) {
                $deviceStatus = 'moving';
            } else { // If speed is 5 or less
                if ($accOn) {
                    $deviceStatus = 'idle'; // ACC is ON but not moving
                } else {
                    $deviceStatus = 'parked'; // ACC is OFF
                }
            }
        }

        try {
            if ($device->status !== $deviceStatus) {
                DB::table('devices')->where('device_id', $terminalId)->update([
                    'status' => $deviceStatus,
                    'status_changed_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            $this->logMessage(
                'ERROR',
                'device_status_update_error.log',
                "Device ID {$device->id} | Status Update Failed | {$e->getMessage()}"
            );
        }

        // FIXED: Distance calculation
        $distance = 0;
        if (isset($this->lastLocation[$terminalId]['coords'])) {
            [$pLat, $pLon] = $this->lastLocation[$terminalId]['coords'];
            $distance = $this->calculateDistance($pLat, $pLon, $latitude, $longitude);
        }

        // FIXED: Battery level calculation (you might need to adjust based on your hardware)
        // For now, using a placeholder - check your device documentation for battery reporting
        // $battPos = $fullHexLen - 12 - 2; // position in hex characters
        // $battHex = substr($hexData, $battPos, 2);
        // $battVal = ($battHex !== false && $battHex !== '') ? hexdec($battHex) : null;
        // // $batteryLevel = 100; // Default to 100% if not available in location packet
        // if ($battVal === null) {
        //     $batteryLevel = null;
        // } elseif ($battVal <= 6) {
        //     $map = [0 => 0, 1 => 15, 2 => 30, 3 => 50, 4 => 70, 5 => 85, 6 => 100];
        //     $batteryLevel = $map[$battVal];
        // } elseif ($battVal > 6 && $battVal <= 100) {
        //     // device may send percentage directly
        //     $batteryLevel = $battVal;
        // } else {
        //     // fallback
        //     $batteryLevel = min(100, round($battVal));
        // }

        // Battery is NOT present in location packet (protocol 0x12 / BT-50).
        // It comes from heartbeat packet (0x13). So we preserve the last known value.
        $lastBatteryRecord = LiveLocation::where('device_id', $terminalId)
            ->whereNotNull('battery_level')
            ->orderByDesc('created_at')
            ->value('battery_level');
        $batteryLevel = $lastBatteryRecord; // null if no heartbeat received yet

        // Save to database
        LiveLocation::create([
            'device_id' => $terminalId,
            'status' => $deviceStatus,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'speed' => $speed,
            'course' => $course,
            'distance' => $distance,
            'battery_level' => $batteryLevel,
            'acc_status' => $accOn,
            'satellite_count' => $satelliteCount,
            'gps_positioned' => $gpsPositioned,
            'timestamp' => $istTime,
            'created_at' => now(),
        ]);




        // FIXED: Geofence checking
        $this->checkGeofence($terminalId, $latitude, $longitude, $speed);

        // FIXED: ACC status change detection
        $this->checkAccStatusChange($terminalId, $accOn, $latitude, $longitude, $speed);

        // Update in-memory cache
        $this->lastLocation[$terminalId] = [
            'coords' => [$latitude, $longitude],
            'status' => $deviceStatus,
            'acc_status' => $accOn,
        ];

        // Log processed data
        $this->logMessage(
            'INFO',
            'location_processed.log',
            "Device:$terminalId,Status:$deviceStatus,Lat:$latitude,Long:$longitude," .
            "Speed:$speed,Course:$course,ACC:" . ($accOn ? 'ON' : 'OFF') . ",Sats:$satelliteCount"
        );

        // Send acknowledgment
        $connection->send($this->createResponsePacket(self::LOCATION_PROTOCOL, $serialNumber));
    }

    // FIXED: Proper alarm packet handling
    protected function handleAlarmPacket($connection, $hexData, $serialNumber)
    {
        if (!isset($connection->terminalId)) {
            $this->logMessage('ERROR', 'terminal_error.log', "No terminalId on connection!");
            return;
        }
        $terminalId = $connection->terminalId;

        // Extract location data (same format as location packet)
        $latitudeHex = substr($hexData, 22, 8);
        $longitudeHex = substr($hexData, 30, 8);
        $speedHex = substr($hexData, 38, 2);
        $latitude = $this->decodeCoordinates($latitudeHex);
        $longitude = $this->decodeCoordinates($longitudeHex);
        $dateTimeHex = substr($hexData, 8, 12);

        // FIXED: Correct position for status information in alarm packet
        // Status info starts after LBS information
        $statusInfoPos = 60; // Adjust based on actual packet structure
        $terminalInfoHex = substr($hexData, $statusInfoPos, 2);
        $voltageHex = substr($hexData, $statusInfoPos + 2, 2);
        $signalHex = substr($hexData, $statusInfoPos + 4, 2);
        $alarmLangHex = substr($hexData, $statusInfoPos + 6, 4);
        $voltageLevel = hexdec($voltageHex);
        $actualVoltage = $this->decodeVoltageLevel($voltageLevel);
        $alarmByteHex = substr($alarmLangHex, 0, 2);
        $alarmType = $this->decodeAlarmType($alarmByteHex);

        // Decode basic data
        $utcTime = $this->decodeDateTime($dateTimeHex);
        $istTime = $this->convertToIST($utcTime);

        $speed = hexdec($speedHex);

        // FIXED: Decode terminal status information
        $terminalInfo = hexdec($terminalInfoHex);
        $oilElectricityConnected = !($terminalInfo & 0x80);
        $gpsTracking = (bool) ($terminalInfo & 0x40);
        $alarmBits = ($terminalInfo >> 3) & 0x07;
        $charging = (bool) ($terminalInfo & 0x04);
        $accHigh = (bool) ($terminalInfo & 0x02);
        $defenseActivated = (bool) ($terminalInfo & 0x01);

        // Save alarm to database
        AlarmLog::create([
            'terminal_id' => $terminalId,
            'alarm_type' => $alarmType,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'speed' => $speed,
            'voltage_level' => $actualVoltage,
            'charging' => $charging,
            'acc_status' => $accHigh,
            'defense_status' => $defenseActivated,
            'timestamp' => now(),
        ]);

        $this->logMessage(
            'INFO',
            'alarm_processed.log',
            "Alarm:$alarmType,Terminal:$terminalId,Lat:$latitude,Long:$longitude," .
            "Speed:$speed,Voltage:$actualVoltage,ACC:" . ($accHigh ? 'ON' : 'OFF')
        );

        $connection->send($this->createResponsePacket(self::ALARM_PROTOCOL, $serialNumber));
    }

    // NEW: Proper heartbeat handling
    protected function handleHeartbeatPacket($connection, $hexData, $serialNumber)
    {
        if (!isset($connection->terminalId)) {
            $this->logMessage('ERROR', 'terminal_error.log', "No terminalId on connection for heartbeat!");
            return;
        }
        $terminalId = $connection->terminalId;

        // Extract status information from heartbeat packet
        // $voltageHex = substr($hexData, 10, 2);
        // $signalHex = substr($hexData, 12, 2);

        // $actualVoltage = $this->decodeVoltageLevel(hexdec($voltageHex));
        // $signalQuality = $this->decodeSignalStrength(hexdec($signalHex));

        $voltageHex = substr($hexData, 10, 2);
        $signalHex = substr($hexData, 12, 2);

        $voltageLevel = hexdec($voltageHex); // raw 0-6 value
        $signalQuality = $this->decodeSignalStrength(hexdec($signalHex));

        // Convert 0-6 voltage level to battery percentage (same scale as alarm packet)
        $batteryMap = [0 => 0, 1 => 15, 2 => 30, 3 => 50, 4 => 70, 5 => 85, 6 => 100];
        $batteryPercent = $batteryMap[$voltageLevel] ?? null;

        $actualVoltage = $this->decodeVoltageLevel($voltageLevel); // for logging only

        // Check for the last known location
        $lastLocation = LiveLocation::where('device_id', $terminalId)
            ->orderByDesc('created_at')
            ->first();

        if ($lastLocation) {
            // If a location exists, update it with new heartbeat info
            $lastLocation->update([
                'battery_level' => $batteryPercent,
                'signal_strength' => $signalQuality,
                'status' => 'idle', // Ensure status is idle/stopped when off
                'updated_at' => now(),
            ]);
        } else {
            // If no location data exists, create a new entry with placeholder coordinates
            LiveLocation::create([
                'device_id' => $terminalId,
                'status' => 'idle',
                'latitude' => 0,    // Default to 0 if no history exists
                'longitude' => 0,   // Default to 0 if no history exists
                'speed' => 0,
                'battery_level' => $batteryPercent,
                'signal_strength' => $signalQuality,
                'timestamp' => now(),
                'created_at' => now(),
            ]);
            $this->logMessage('INFO', 'location_processed.log', "Created initial location entry from heartbeat for $terminalId");
        }

        $this->logMessage(
            'INFO',
            'heartbeat_processed.log',
            "Heartbeat:$terminalId,Voltage:$batteryPercent,Signal:$signalQuality"
        );

        $connection->send($this->createResponsePacket(self::HEARTBEAT_PROTOCOL, $serialNumber));
    }

    // FIXED: Proper geofence checking
    protected function checkGeofence($terminalId, $latitude, $longitude, $speed)
    {
        $wasInside = $this->lastLocation[$terminalId]['inside_fence'] ?? null;

        // Get all active geofences for this device
        $geofences = Geofence::where('device_id', $terminalId)
            ->where('is_active', true)
            ->get();

        $currentlyInside = false;
        foreach ($geofences as $geofence) {
            if ($this->pointInPolygon($latitude, $longitude, $geofence->coordinates)) {
                $currentlyInside = true;

                // Check for fence entry
                if ($wasInside === false) {
                    AlarmLog::create([
                        'terminal_id' => $terminalId,
                        'alarm_type' => 'Fence In Alarm',
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'speed' => $speed,
                        'geofence_name' => $geofence->name,
                        'created_at' => now(),
                    ]);
                    $this->logMessage('INFO', 'geofence_alert.log', "Device $terminalId entered geofence: {$geofence->name}");
                }
                break;
            }
        }

        // Check for fence exit
        if ($wasInside === true && !$currentlyInside) {
            AlarmLog::create([
                'terminal_id' => $terminalId,
                'alarm_type' => 'Fence Out Alarm',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'speed' => $speed,
                'created_at' => now(),
            ]);
            $this->logMessage('INFO', 'geofence_alert.log', "Device $terminalId exited geofence");
        }

        $this->lastLocation[$terminalId]['inside_fence'] = $currentlyInside;
    }

    // FIXED: ACC status change detection
    protected function checkAccStatusChange($terminalId, $currentAcc, $latitude, $longitude, $speed)
    {
        // First, try the fast in-memory cache for the previous status
        $prevAcc = $this->lastLocation[$terminalId]['acc_status'] ?? null;

        // If the cache is empty (like after a restart), get the last status from the database
        if ($prevAcc === null) {
            $lastRecord = LiveLocation::where('device_id', $terminalId)->latest('timestamp')->first();
            if ($lastRecord) {
                $prevAcc = (bool) $lastRecord->acc_status;
            }
        }

        // Now, with a reliable previous state, check for a change and create an alarm
        if ($prevAcc !== null && $currentAcc !== $prevAcc) {
            $alarmType = $currentAcc ? 'Ignition ON' : 'Ignition OFF';
            AlarmLog::create([
                'terminal_id' => $terminalId,
                'alarm_type' => $alarmType,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'speed' => $speed,
                'created_at' => now(),
            ]);
            $this->logMessage('INFO', 'ignition_alert.log', "Device $terminalId ignition " . ($currentAcc ? 'ON' : 'OFF'));
        }
    }


    // Add this new function to your class
    public function checkOfflineDevices()
    {
        $this->logMessage('INFO', 'health_check.log', 'Running offline device check...');
        $offlineThreshold = now()->subMinutes(10); // A device is offline if no data for 10 minutes

        // Find devices that haven't sent data recently but are not yet marked as 'offline'
        $devicesToCheck = LiveLocation::where('updated_at', '<', $offlineThreshold)
            ->where('status', '!=', 'offline')
            ->get();

        foreach ($devicesToCheck as $device) {
            $this->logMessage('INFO', 'health_check.log', "Device {$device->device_id} is now offline.");

            // Create an offline alarm
            AlarmLog::create([
                'terminal_id' => $device->device_id,
                'alarm_type' => 'Device Offline',
                'latitude' => $device->latitude,
                'longitude' => $device->longitude,
                'created_at' => now()
            ]);

            // Update the device's status
            $device->update(['status' => 'offline']);
        }
    }

    // Helper methods
    protected function getLastStatus($terminalId)
    {
        return $this->lastLocation[$terminalId]['status']
            ?? LiveLocation::where('device_id', $terminalId)
                ->orderByDesc('created_at')
                ->value('status');
    }

    protected function decodeVoltageLevel($level)
    {
        // According to G18 spec: 0-6 scale
        $voltageMap = [
            0 => 0,      // No Power
            1 => 3.3,    // Extremely Low
            2 => 3.5,    // Very Low
            3 => 3.7,    // Low
            4 => 3.9,    // Medium
            5 => 4.1,    // High
            6 => 4.2,    // Very High
        ];
        return $voltageMap[$level] ?? 0;
    }

    protected function decodeSignalStrength($strength)
    {
        $signalMap = [
            0x00 => 'No Signal',
            0x01 => 'Very Weak',
            0x02 => 'Weak',
            0x03 => 'Good',
            0x04 => 'Strong',
        ];
        return $signalMap[$strength] ?? 'Unknown';
    }

    protected function pointInPolygon($lat, $lon, $polygon)
    {
        $vertices = json_decode($polygon, true);
        if (!$vertices || count($vertices) < 3)
            return false;

        $x = $lon;
        $y = $lat;
        $inside = false;

        for ($i = 0, $j = count($vertices) - 1; $i < count($vertices); $j = $i++) {
            $xi = $vertices[$i][1]; // longitude
            $yi = $vertices[$i][0]; // latitude
            $xj = $vertices[$j][1];
            $yj = $vertices[$j][0];

            if (
                (($yi > $y) !== ($yj > $y)) &&
                ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)
            ) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    // Keep existing methods but with fixes
    protected function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371;
        $lat1 = deg2rad($lat1);
        $lon1 = deg2rad($lon1);
        $lat2 = deg2rad($lat2);
        $lon2 = deg2rad($lon2);

        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos($lat1) * cos($lat2) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    protected function createResponsePacket($protocolNumber, $serialNumber)
    {
        $length = "05";

        if (strlen($protocolNumber) % 2 != 0 || strlen($serialNumber) % 2 != 0) {
            $this->logMessage('ERROR', 'hex_error.log', "Invalid protocol/serial hex: Protocol $protocolNumber, Serial $serialNumber");
            return false;
        }

        $data = hex2bin("$length$protocolNumber$serialNumber");
        if ($data === false) {
            $this->logMessage('ERROR', 'hex_error.log', "Failed to convert to binary: $length$protocolNumber$serialNumber");
            return false;
        }

        $crc = $this->calculateCRC($data);
        $response = hex2bin(self::START_BIT . $length . $protocolNumber . $serialNumber . $crc . self::END_BIT);

        return $response;
    }

    protected function decodeDateTime($hex)
    {
        $year = hexdec(substr($hex, 0, 2)) + 2000;
        $month = hexdec(substr($hex, 2, 2));
        $day = hexdec(substr($hex, 4, 2));
        $hour = hexdec(substr($hex, 6, 2));
        $minute = hexdec(substr($hex, 8, 2));
        $second = hexdec(substr($hex, 10, 2));

        if ($month < 1 || $month > 12 || $day < 1 || $day > 31 || $hour > 23 || $minute > 59 || $second > 59) {
            $this->logMessage('ERROR', 'date_error.log', "Invalid date values - Hex: $hex");
            return "0000-00-00 00:00:00";
        }

        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
    }

    protected function convertToIST($utcTime)
    {
        if ($utcTime == "0000-00-00 00:00:00")
            return $utcTime;

        try {
            $date = new DateTime($utcTime, new DateTimeZone('UTC'));
            $date->setTimezone(new DateTimeZone('Asia/Kolkata'));
            return $date->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            $this->logMessage('ERROR', 'date_conversion_error.log', "Failed to convert UTC time: $utcTime");
            return "0000-00-00 00:00:00";
        }
    }

    protected function decodeCoordinates($hex)
    {
        $decimal = hexdec($hex);
        if ($decimal > 0x7FFFFFFF) {
            $decimal -= 0x100000000;
        }

        // Convert from protocol format to decimal degrees
        $minutes = $decimal / 30000;
        $degrees = floor($minutes / 60);
        $remainingMinutes = $minutes - ($degrees * 60);
        $decimalDegrees = $degrees + ($remainingMinutes / 60);

        return round($decimalDegrees, 6);
    }

    protected function decodeAlarmType($hex)
    {
        $alarmTypes = [
            '00' => 'Normal',
            '01' => 'SOS Alarm',
            '02' => 'Power Cut Alarm',
            '03' => 'Shock Alarm',
            '04' => 'Fence In Alarm',
            '05' => 'Fence Out Alarm',
            '06' => 'Over Speed Alarm',
            '29' => 'Rapid Acceleration',
            '30' => 'Sudden Brake',
            '4C' => 'Sharp Turn',
        ];

        return $alarmTypes[strtoupper($hex)] ?? "Unknown Alarm (0x$hex)";
    }

    protected function calculateCRC($data)
    {
        $crc = 0xFFFF;
        for ($i = 0; $i < strlen($data); $i++) {
            $byte = ord($data[$i]);
            $crc ^= $byte;
            for ($j = 0; $j < 8; $j++) {
                if ($crc & 0x0001) {
                    $crc = ($crc >> 1) ^ 0xA001;
                } else {
                    $crc >>= 1;
                }
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    protected function logMessage($level, $file, $message)
    {
        $logPath = __DIR__ . '/../../logs/' . $file;
        if (!file_exists(dirname($logPath))) {
            mkdir(dirname($logPath), 0777, true);
        }

        $logEntry = date('[Y-m-d H:i:s] ') . "[$level] $message" . PHP_EOL;
        file_put_contents($logPath, $logEntry, FILE_APPEND);
        print ("\n$level........$message\n");
    }

    protected function cutOil($connection, $terminalId)
    {
        $packet = hex2bin("787812800C0011427952454C41592C3123000087930D0A");
        try {
            $isSent = $connection->send($packet);
            $this->logMessage('INFO', 'oil_cut_log.txt', "Oil cut command sent for Terminal ID $terminalId");
            return $isSent;
        } catch (Exception $e) {
            $this->logMessage('ERROR', 'oil_cut_debug.log', "Error in cutOil: " . $e->getMessage());
            return false;
        }
    }

    protected function restoreOil($connection, $terminalId)
    {
        $packet = hex2bin("787812800C0011428052454C41592C30230000BEC20D0A");
        try {
            $isSent = $connection->send($packet);
            $this->logMessage('INFO', 'oil_restore_log.txt', "Oil restore command sent for Terminal ID $terminalId");
            return $isSent;
        } catch (Exception $e) {
            $this->logMessage('ERROR', 'oil_restore_debug.log', "Error in restoreOil: " . $e->getMessage());
            return false;
        }
    }

    public function getConnectionByTerminalId($terminalId)
    {
        $this->logMessage('DEBUG', 'connection_check.log', "Active connection count: " . count($this->tcpWorker->connections));

        foreach ($this->tcpWorker->connections as $conn) {
            if (isset($conn->terminalId)) {
                $this->logMessage('DEBUG', 'connection_check.log', "Checking connection: $conn->terminalId vs $terminalId");
            }

            if (isset($conn->terminalId) && $conn->terminalId === $terminalId) {
                $this->logMessage('DEBUG', 'terminal_debug.log', "API Terminal ID: $terminalId, Connection Terminal ID: $conn->terminalId");
                $this->logMessage('INFO', 'connection_check.log', "Match found for terminalId: $terminalId");
                return $conn;
            }
        }

        $this->logMessage('ERROR', 'connection_check.log', "No connection found for terminalId: $terminalId");
        return null;
    }
}
