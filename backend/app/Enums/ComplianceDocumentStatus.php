<?php

namespace App\Enums;

enum ComplianceDocumentStatus: string
{
    case Valid = 'valid';
    case Expired = 'expired';
    case Revoked = 'revoked';
}
