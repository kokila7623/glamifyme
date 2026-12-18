<?php
declare(strict_types=1);

/**
 * Optional SMS notifications through the Twilio REST API.
 * Does nothing unless TWILIO_* settings exist in the environment, and a failed SMS
 * never blocks a booking. Uses plain PHP streams, so no Composer package is needed.
 */
final class Notifier
{
    public static function enabled(): bool
    {
        return env('TWILIO_ACCOUNT_SID') && env('TWILIO_AUTH_TOKEN') && env('TWILIO_FROM_NUMBER');
    }

    public static function sms(string $tenDigitPhone, string $body): bool
    {
        if (!self::enabled()) {
            return false;
        }
        $sid = (string)env('TWILIO_ACCOUNT_SID');
        $to  = (string)env('SMS_COUNTRY_CODE', '+91') . $tenDigitPhone;

        $context = stream_context_create(['http' => [
            'method'        => 'POST',
            'timeout'       => 5,
            'ignore_errors' => true,
            'header'        => "Content-Type: application/x-www-form-urlencoded\r\n"
                             . 'Authorization: Basic ' . base64_encode($sid . ':' . env('TWILIO_AUTH_TOKEN')) . "\r\n",
            'content'       => http_build_query(['To' => $to, 'From' => env('TWILIO_FROM_NUMBER'), 'Body' => $body]),
        ]]);

        $result = @file_get_contents("https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json", false, $context);
        $status = isset($http_response_header[0]) ? (int)substr($http_response_header[0], 9, 3) : 0;
        if ($result === false || $status < 200 || $status >= 300) {
            error_log('GlamifyMe: Twilio SMS failed (HTTP ' . $status . ')');
            return false;
        }
        return true;
    }
}
