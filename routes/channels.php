<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Every signed-in user sees every monitor.
Broadcast::channel('raqib', fn (User $user) => true);
