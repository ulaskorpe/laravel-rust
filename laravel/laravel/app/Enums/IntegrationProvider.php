<?php

namespace App\Enums;

enum IntegrationProvider: string
{
    case Zernio = 'zernio';
    case Ayrshare = 'ayrshare';
    case Telegram = 'telegram';
    case WhatsApp = 'whatsapp';
    case Instagram = 'instagram';
}
