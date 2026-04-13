<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserDevice;
use App\Models\VehicleNotification;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;
use App\Models\Chat;
use App\Models\Message;
use Carbon\Carbon;

class SendmessageController extends Controller
{

 public function sendMessage(Request $request)
{
    $request->validate([
        'user_id'        => 'required|exists:users,id',
        'custom_message' => 'required|string|max:1000',
        'visitor_name'   => 'required|string|max:255',
        'visitor_phone'  => 'required|string|max:20',
        'vehicle_number' => 'required|string|max:50'
    ]);

    try {

        $vehicleId     = session('vehicle_id');
        $ownerId       = $request->user_id;
        $visitorName   = $request->visitor_name;
        $visitorPhone  = $request->visitor_phone;
        $vehicleNumber = $request->vehicle_number;

        if (!$visitorPhone) {
            return response()->json([
                'status'  => false,
                'message' => 'Visitor phone missing'
            ], 422);
        }

        // ? SAVE NOTIFICATION
        $notification = VehicleNotification::create([
            'vehicle_id'    => $vehicleId,
            'owner_id'      => $ownerId,
            'visitor_name'  => $visitorName,
            'visitor_phone' => $visitorPhone,
            'reason'        => $request->custom_message,
            'status'        => 0
        ]);

        // ? OPEN CHAT DHUNDHO — closed mila toh naya banao
        $chat = Chat::where('vehicle_id', $vehicleId)
                    ->where('owner_id', $ownerId)
                    ->where('visitor_phone', $visitorPhone)
                    ->where('status', 0)   // sirf open chat
                    ->latest()
                    ->first();

        if (!$chat) {
            // ? Naya chat banao (pehli baar ya closed ke baad)
            $chat = Chat::create([
                'vehicle_id'      => $vehicleId,
                'owner_id'        => $ownerId,
                'visitor_phone'   => $visitorPhone,
                'visitor_name'    => $visitorName,
                'last_message_at' => now(),
                'status'          => 0
            ]);
        }

        // ? MESSAGE
        $message = Message::create([
            'chat_id'   => $chat->id,
            'sender_id' => null,
            'message'   => $request->custom_message,
            'type'      => 'text'
        ]);

        // ? UPDATE CHAT
        $chat->update([
            'last_message_at' => now()
        ]);

        // ? PUSH NOTIFICATION
        $tokens = UserDevice::where('user_id', $ownerId)
            ->pluck('fcm_token')
            ->filter()
            ->toArray();

        if (!empty($tokens)) {
            app(FirebaseService::class)->sendToMany(
                $tokens,
                'New Message',
                $request->custom_message,
                [
                    'type'          => 'chat',
                    'chat_id'       => (string) $chat->id,
                    'vehicle_id'    => (string) $vehicleId,
                    'visitor_name'  => $visitorName,
                    'visitor_phone' => $visitorPhone,
                    'vehicle_no'    => $vehicleNumber
                ]
            );
        }

        // ? FINAL RESPONSE
        return response()->json([
            'status'  => true,
            'message' => 'Message sent successfully',
            'data'    => [
                'chat_id'         => $chat->id,
                'notification_id' => $notification->id,

                'message' => [
                    'id'        => $message->id,
                    'text'      => $message->message,
                    'time'      => $message->created_at->format('h:i A'),
                    'timestamp' => $message->created_at
                ],

                'visitor' => [
                    'name'  => $visitorName,
                    'phone' => $visitorPhone
                ],

                'vehicle' => [
                    'id'     => $vehicleId,
                    'number' => $vehicleNumber
                ]
            ]
        ]);

    } catch (\Exception $e) {

        Log::error('Send Message Error', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status'  => false,
            'message' => 'Failed to send message'
        ], 500);
    }
}
    // ? GET LATEST CHATS (Owner side)
   public function getLatestChats(Request $request)
{
    try {

        $ownerId = auth()->id();

        $chats = Chat::with(['messages' => function ($q) {
                $q->latest()->limit(1);
            }])
            ->where('owner_id', $ownerId)
            ->orderBy('last_message_at', 'desc')
            ->get();

        $data = $chats->map(function ($chat) {

            $lastMessage = $chat->messages->first();

            return [

                'chat_id' => $chat->id,

                // ? VISITOR INFO
                'visitor' => [
                    'name'  => $chat->visitor_name,
                    'phone' => $chat->visitor_phone,
                ],

                // ? VEHICLE INFO
                'vehicle' => [
                    'id' => $chat->vehicle_id,
                ],

                // ? LAST MESSAGE
                'last_message' => $lastMessage ? [
                    'id'        => $lastMessage->id,
                    'text'      => $lastMessage->message,
                    'time'      => $lastMessage->created_at->format('h:i A'),
                    'timestamp' => $lastMessage->created_at,
                    'is_owner'  => $lastMessage->sender_id ? true : false
                ] : null,

                // ? SORTING FIELD
                'last_message_at' => $chat->last_message_at
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Chats fetched successfully',
            'data' => $data
        ]);

    } catch (\Exception $e) {

        \Log::error('Get Chats Error', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Failed to fetch chats'
        ], 500);
    }
}

public function ownerSendMessage(Request $request)
{
    $request->validate([
        'chat_id' => 'required|exists:chats,id',
        'message' => 'required|string|max:1000'
    ]);

    try {

        $ownerId = auth()->id();

        // ? Get chat
        $chat = Chat::where('id', $request->chat_id)
                    ->where('owner_id', $ownerId)
                    ->first();

        if (!$chat) {
            return response()->json([
                'status' => false,
                'message' => 'Chat not found'
            ], 404);
        }

        // ? Save message (owner side)
        $message = Message::create([
            'chat_id'   => $chat->id,
            'sender_id' => $ownerId, // ?? owner
            'message'   => $request->message,
            'type'      => 'text'
        ]);

        // ? Update last message time
        $chat->update([
            'last_message_at' => now()
        ]);

        // ? OPTIONAL: Send SMS / Push to visitor (future)
        // (since visitor has no user_id usually)

        return response()->json([
            'status' => true,
            'message' => 'Reply sent successfully',

            'data' => [
                'chat_id' => $chat->id,

                'message' => [
                    'id' => $message->id,
                    'text' => $message->message,
                    'type' => 'sent',
                    'time' => $message->created_at->format('h:i A'),
                    'timestamp' => $message->created_at
                ],

                'visitor' => [
                    'name' => $chat->visitor_name,
                    'phone' => $chat->visitor_phone
                ]
            ]
        ]);

    } catch (\Exception $e) {

        \Log::error('Owner Send Message Error', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Failed to send reply'
        ], 500);
    }
}
public function getLatestMessage($chatId)
{
    try {

        $ownerId = auth()->id();

        // ? Check chat belongs to owner
        $chat = Chat::where('id', $chatId)
            ->where('owner_id', $ownerId)
            ->first();

        if (!$chat) {
            return response()->json([
                'status' => false,
                'message' => 'Chat not found'
            ], 404);
        }

        // ? Get latest message
        $message = Message::where('chat_id', $chatId)
            ->latest()
            ->first();

        if (!$message) {
            return response()->json([
                'status' => true,
                'message' => 'No messages found',
                'data' => null
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Latest message fetched',

            'data' => [
                'chat_id' => $chat->id,

                'message' => [
                    'id' => $message->id,
                    'text' => $message->message,
                    'type' => $message->sender_id ? 'sent' : 'received',
                    'time' => $message->created_at->format('h:i A'),
                    'timestamp' => $message->created_at
                ],

                'visitor' => [
                    'name' => $chat->visitor_name,
                    'phone' => $chat->visitor_phone
                ]
            ]
        ]);

    } catch (\Exception $e) {

        \Log::error('Latest Message Error', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Failed to fetch message'
        ], 500);
    }
}
public function getMessages($chatId)
{
    try {
        $chat = Chat::find($chatId);

        if (!$chat) {
            return response()->json([
                'status'  => false,
                'message' => 'Chat not found'
            ], 404);
        }

        // ? Chat band hai toh block karo
        if ($chat->isClosed()) {
            return response()->json([
                'status'  => false,
                'closed'  => true,
                'message' => 'This chat has been closed.',
                'data'    => []
            ], 403);
        }

        // ? last_id se sirf naye messages lo (optional optimization)
        $lastId = request()->query('last_id', 0);

        $messages = Message::where('chat_id', $chatId)
            ->where('id', '>', $lastId)        // ? sirf naye messages
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($msg) {
                return [
                    'id'        => $msg->id,
                    'message'   => $msg->message,
                    'sender_id' => $msg->sender_id,
                    'type'      => $msg->sender_id ? 'sent' : 'received',
                    'time'      => $msg->created_at->format('h:i A'),
                    'timestamp' => $msg->created_at,
                ];
            });

        return response()->json([
            'status' => true,
            'closed' => false,
            'data'   => $messages
        ]);

    } catch (\Exception $e) {
        \Log::error('Get Messages Error', ['error' => $e->getMessage()]);

        return response()->json([
            'status'  => false,
            'message' => 'Failed to load messages'
        ], 500);
    }
}

// ? CLOSE CHAT (Owner only)
public function closeChat(Request $request, $chatId)
{
    try {
        $ownerId = auth()->id();

        $chat = Chat::where('id', $chatId)
                    ->where('owner_id', $ownerId)
                    ->first();

        if (!$chat) {
            return response()->json([
                'status'  => false,
                'message' => 'Chat not found'
            ], 404);
        }

        if ($chat->isClosed()) {
            return response()->json([
                'status'  => false,
                'message' => 'Chat is already closed'
            ], 409);
        }

        $chat->update([
            'status'    => 1,
            'closed_at' => now()
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Chat closed successfully',
            'data'    => [
                'chat_id'   => $chat->id,
                'closed_at' => $chat->closed_at
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Close Chat Error', ['error' => $e->getMessage()]);
        return response()->json([
            'status'  => false,
            'message' => 'Failed to close chat'
        ], 500);
    }
}
public function showChat($id)
{
    // ? Sirf owner load karo, vehicle relationship nahi
    $chat = Chat::with('owner')->findOrFail($id);

    // ? vehicle_number session ya chat se lo
    $vehicleNumber  = session('vehicle_number') ?? 'N/A';

    // ? Owner phone
    $phoneNumber    = $chat->owner->phone           ?? null;
    $alternatePhone = $chat->owner->alternate_phone ?? null;

    return view('parking-tag.contact-owner', [
        'chat'           => $chat,
        'vehicleNumber'  => $vehicleNumber,
        'phoneNumber'    => $phoneNumber,
        'alternatePhone' => $alternatePhone,
    ]);
}
    public function getVisitorNotifications()
    {
        $chats = Chat::latest()->get();

        return response()->json([
            'status' => true,
            'data' => $chats->map(function ($chat) {

                $lastMsg = Message::where('chat_id', $chat->id)
                    ->latest()
                    ->first();

                return [
                    'chat_id' => $chat->id,
                    'vehicle_number' => $chat->vehicle_number,
                    'visitor_name' => $chat->visitor_name,
                    'visitor_phone' => $chat->visitor_phone,
                    'last_message' => $lastMsg->message ?? '',
                    'time' => $lastMsg ? $lastMsg->created_at->format('h:i A') : ''
                ];
            })
        ]);
    }
}