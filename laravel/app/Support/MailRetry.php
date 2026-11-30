<?php
namespace App\Support;
use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;
class MailRetry
{
    public static function send(Closure $send, string $context, int $attempts = 5, int $sleepSeconds = 120): void
    {
        set_time_limit(0);
        for ($i = 1; $i <= $attempts; $i++) {
            try {
                $send();
                return;
            } catch (Throwable $e) {
                report($e);
                Log::error('Mail send failed', [
                    'context' => $context,
                    'attempt' => $i,
                    'attempts' => $attempts,
                    'message' => $e->getMessage(),
                ]);
                if ($i >= $attempts) {
                    return;
                }
                sleep($sleepSeconds);
            }
        }
    }
}
