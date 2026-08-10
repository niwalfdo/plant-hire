<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case Available = 'available';
    case OnHire = 'on_hire';
    case Maintenance = 'maintenance';
    case Retired = 'retired';
}
