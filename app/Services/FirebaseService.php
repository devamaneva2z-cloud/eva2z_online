<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebaseService
{
    protected $messaging;

    public function __construct()
    {
        $factory = (new Factory)->withServiceAccount(config('firebase.credentials.file'));
        $this->messaging = $factory->createMessaging();
    }

    
    public function sendToMany(array $tokens, string $title, string $body, array $data = [])
    {
        if (empty($tokens)) return;

        // ? notification block hatao, title/body data mein daalo
        $data['title'] = $title;
        $data['body']  = $body;

        $message = CloudMessage::new()->withData($data);  // ? withNotification hata diya

        foreach (array_chunk($tokens, 500) as $chunk) {
            $this->messaging->sendMulticast($message, $chunk);
        }
    }
    public function sendDataMessage(string $token, array $data)
    {
        $message = CloudMessage::new()->withData($data);
        $this->messaging->send($message->withChangedTarget('token', $token));
    }
}
