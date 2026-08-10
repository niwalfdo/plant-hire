<?php

namespace App\Enums;

enum ComplianceDocumentType: string
{
    case Insurance = 'insurance';
    case Induction = 'induction';
    case Licence = 'licence';
    case Inspection = 'inspection';
    case Certification = 'certification';
    case Other = 'other';
}
