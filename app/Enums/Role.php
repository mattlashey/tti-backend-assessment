<?php

namespace App\Enums;

enum Role: string
{
    case Clinician = 'clinician';
    case Patient   = 'patient';
}
