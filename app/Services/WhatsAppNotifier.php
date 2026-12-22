<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppNotifier
{
    public function send(string $message, bool $urgent = false): array
    {
        $cfg = config('monee_notifications.whatsapp');
        $to = $cfg['to'] ?? '';
        $bot = $cfg['bot_name'] ?? 'Moneé';
        $prefix = $urgent ? "🚨 [URGENTE] {$bot}" : "🔔 {$bot}";
        $body = $prefix . "\n" . $message;

        if (!($cfg['enabled'] ?? false) || !$to) {
            Log::info('monee.whatsapp.skipped', ['to' => $to, 'urgent' => $urgent, 'message' => $message]);
            return ['sent' => false, 'reason' => 'disabled_or_missing_to', 'preview' => $body];
        }

        $provider = $cfg['provider'] ?? 'meta';
        try {
            if ($provider === 'twilio') {
                return $this->sendTwilio($cfg, $to, $body);
            }
            return $this->sendMeta($cfg, $to, $body);
        } catch (\Throwable $e) {
            Log::error('monee.whatsapp.failed', ['error' => $e->getMessage(), 'urgent' => $urgent]);
            return ['sent' => false, 'reason' => 'exception', 'error' => $e->getMessage()];
        }
    }

    private function sendMeta(array $cfg, string $to, string $body): array
    {
        $token = $cfg['meta_token'] ?? '';
        $phoneNumberId = $cfg['meta_phone_number_id'] ?? '';
        $version = $cfg['meta_api_version'] ?? 'v21.0';
        if (!$token || !$phoneNumberId) {
            Log::warning('monee.whatsapp.meta_missing_config');
            return ['sent' => false, 'reason' => 'missing_meta_config'];
        }

        $url = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";
        $toDigits = preg_replace('/[^0-9]/', '', $to);
        $res = Http::withToken($token)->post($url, [
            'messaging_product' => 'whatsapp',
            'to' => $toDigits,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $body],
        ]);

        if ($res->successful()) {
            return ['sent' => true, 'provider' => 'meta', 'response' => $res->json()];
        }

        Log::error('monee.whatsapp.meta_error', ['status' => $res->status(), 'body' => $res->body()]);
        return ['sent' => false, 'provider' => 'meta', 'status' => $res->status(), 'response' => $res->json()];
    }

    private function sendTwilio(array $cfg, string $to, string $body): array
    {
        $sid = $cfg['twilio_sid'] ?? '';
        $token = $cfg['twilio_token'] ?? '';
        $from = $cfg['twilio_from'] ?? '';
        if (!$sid || !$token || !$from) {
            Log::warning('monee.whatsapp.twilio_missing_config');
            return ['sent' => false, 'reason' => 'missing_twilio_config'];
        }

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
        $toFmt = str_starts_with($to, 'whatsapp:') ? $to : 'whatsapp:' . $to;
        $res = Http::asForm()->withBasicAuth($sid, $token)->post($url, [
            'From' => $from,
            'To' => $toFmt,
            'Body' => $body,
        ]);

        if ($res->successful()) {
            return ['sent' => true, 'provider' => 'twilio', 'response' => $res->json()];
        }
        Log::error('monee.whatsapp.twilio_error', ['status' => $res->status(), 'body' => $res->body()]);
        return ['sent' => false, 'provider' => 'twilio', 'status' => $res->status(), 'response' => $res->json()];
    }
}
