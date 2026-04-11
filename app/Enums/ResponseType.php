<?php

namespace App\Enums;

enum ResponseType: string
{
    case SCALE = 'scale_1_5';
    case YES_NO = 'yes_no';
    case FREE_TEXT = 'free_text';
}
