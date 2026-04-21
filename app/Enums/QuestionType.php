<?php

namespace App\Enums;

enum QuestionType: string
{
    case Scale = 'scale_1_5';
    case YesNo = 'yes_no';
    case Text = 'free_text';
}
