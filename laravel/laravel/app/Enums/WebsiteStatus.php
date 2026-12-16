<?php

namespace App\Enums;

enum WebsiteStatus: string
{
    case Online = 'online';
    case UnderConstruction = 'under_construction';
    case MaintenancePhase = 'maintenance_phase';
    case Suspended = 'suspended';
}
