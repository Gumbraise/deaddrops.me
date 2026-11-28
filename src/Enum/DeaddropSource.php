<?php

namespace App\Enum;

enum DeaddropSource: string
{
    /** Imported from the public deaddrops.com database. */
    case DeaddropsCom = 'deaddrops_com';
    /** Added by a deaddrops.me user. Never sent anywhere else. */
    case Local = 'local';
}
