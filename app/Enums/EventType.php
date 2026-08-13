<?php

namespace App\Enums;

enum EventType: string
{
    case Exception = 'exception';
    case Log = 'log';
}
