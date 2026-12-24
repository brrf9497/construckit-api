<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case Operational = 'operational';
    case InMaintenance = 'in_maintenance';
    case OutOfService = 'out_of_service';
}
