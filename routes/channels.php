<?php

use Illuminate\Support\Facades\Broadcast;



Broadcast::channel('gas-monitoring', function ($user) {
    return (bool) $user->is_active;
});