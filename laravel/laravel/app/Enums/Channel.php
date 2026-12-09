<?php

namespace App\Enums;

enum Channel: string
{
    case WhatsApp = 'whatsapp';
    case Instagram = 'instagram';
    case Telegram = 'telegram';
    case Facebook = 'facebook';
    case Web = 'web';
}
