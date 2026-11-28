<?php

namespace App\Import\DeaddropsCom;

final class ImportAlreadyRunningException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Another deaddrops.com import is already running.');
    }
}
