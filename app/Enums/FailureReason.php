<?php

namespace App\Enums;

enum FailureReason: string
{
    case WrongAnswer = 'wrong_answer';
    case Timeout = 'timeout';
    case FocusLost = 'focus_lost';
}
