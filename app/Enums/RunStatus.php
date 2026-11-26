<?php

namespace App\Enums;

enum RunStatus: string
{
    case InProgress = 'in_progress';
    case Passed = 'passed';
    case Failed = 'failed';
    case Abandoned = 'abandoned';
}
