<?php

namespace WiegertSchouten\Laposta\Jobs;

use WiegertSchouten\Laposta\LapostaClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class SubscribeToLaposta implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [30, 120, 600];

    public function __construct(public string $list, public string $ip, public array $values) {}

    public function handle(LapostaClient $client): void
    {
        try {
            $client->subscribe($this->list, $this->ip, $this->values);
        } catch (RuntimeException $e) {
            if ($e->getCode() >= 400 && $e->getCode() < 500 && ! in_array($e->getCode(), [408, 429])) {
                $this->fail($e);

                return;
            }

            throw $e;
        }
    }
}
