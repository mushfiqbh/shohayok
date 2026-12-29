<?php

namespace App\Services\Sms;

/**
 * Sends SMS alerts. The default implementation only logs them. Plug in a real
 * provider (for example SSL Wireless or Twilio) by binding another class in
 * AppServiceProvider, with its credentials in .env.
 */
interface SmsGateway
{
    public function send(string $phone, string $message): void;
}
