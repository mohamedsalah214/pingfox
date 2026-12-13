<?php

namespace App\Alerting\Senders;

use App\Alerting\Alert;
use App\Models\NotificationChannel;

interface AlertSender
{
    /**
     * Deliver the alert or throw — a thrown exception lets the queue retry.
     */
    public function send(NotificationChannel $channel, Alert $alert): void;
}
