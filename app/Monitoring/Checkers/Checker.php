<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;

interface Checker
{
    public function check(Monitor $monitor): CheckResult;
}
