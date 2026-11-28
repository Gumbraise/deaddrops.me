<?php

namespace App\Push;

enum PushPlatform: string
{
    case Ios = 'ios';
    case Android = 'android';
}
