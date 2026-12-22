<?php

namespace App\Console\Commands;

use App\Services\WhatsAppNotifier;
use Illuminate\Console\Command;

class MoneeNotify extends Command
{
    protected $signature = 'monee:notify {message : Mensaje a enviar} {--urgent : Marcar como urgente}';
    protected $description = 'Envía una notificación por WhatsApp (Moneé bot)';

    public function handle(WhatsAppNotifier $notifier): int
    {
        $message = (string) $this->argument('message');
        $urgent = (bool) $this->option('urgent');
        $result = $notifier->send($message, $urgent);

        if ($result['sent'] ?? false) {
            $this->info('Notificación enviada.');
            return self::SUCCESS;
        }

        $this->warn('Notificación no enviada: ' . ($result['reason'] ?? 'unknown'));
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return self::SUCCESS;
    }
}
