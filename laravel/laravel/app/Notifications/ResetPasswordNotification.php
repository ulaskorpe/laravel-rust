<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /**
     * Send the reset mail in the language the user saved in their settings.
     *
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $locale = $notifiable instanceof User ? $notifiable->setting?->lang : null;

        if (in_array($locale, ['en', 'tr'], true)) {
            $this->locale($locale);
        }

        return parent::toMail($notifiable);
    }
}
