<?php

namespace App\Observers;

use App\Mail\MessageMail;
use App\Models\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MessageObserver
{
    /**
     * Handle the Message "created" event.
     */
    public function created(Message $message): void
    {
        // Email gönder (hata olsa bile mesaj gönderimi başarılı sayılır)
        try {
            $toUser = $message->toUser;
            if ($toUser && !empty($toUser->email)) {
                Mail::to($toUser->email)->send(new MessageMail(
                    $message->subject,
                    $message->message
                ));
            }
        } catch (\Exception $mailException) {
            // Email gönderim hatası mesaj gönderimini engellemez
         //   Log::error('Mesaj email gönderim hatası: ' . $mailException->getMessage());
            appSysLog('MessageObserver', 'email_error', json_encode($mailException->getMessage(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
}
