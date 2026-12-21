<?php

namespace Devomo\Laposta;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LapostaClient
{
    public function lists(): array
    {
        return collect($this->request('list')['data'])
            ->pluck('list')
            ->map(fn ($list) => ['value' => $list['list_id'], 'label' => $list['name']])
            ->all();
    }

    public function fields(string $list): array
    {
        return collect($this->request('field', ['list_id' => $list])['data'])
            ->pluck('field')
            ->map(fn ($field) => [
                'key' => $field['is_email'] ? 'email' : $field['custom_name'],
                'label' => $field['name'],
                'required' => $field['is_email'] || $field['required'],
            ])
            ->sortByDesc(fn ($field) => $field['key'] === 'email')
            ->values()->all();
    }

    public function subscribe(string $list, string $ip, array $values): void
    {
        $email = $values['email'];
        unset($values['email']);

        $this->request('member', [
            'list_id' => $list,
            'ip' => $ip,
            'email' => $email,
            'custom_fields' => $values,
            'options' => ['upsert' => 'true', 'suppress_reactivation' => 'true'],
        ]);
    }

    private function request(string $resource, array $params = []): array
    {
        $key = config('statamic-laposta.api_key');
        if (blank($key)) {
            throw new RuntimeException('Stel LAPOSTA_API_KEY in via .env.', 401);
        }

        $http = Http::baseUrl('https://api.laposta.nl/v2')
            ->withBasicAuth($key, '')->withoutRedirecting()
            ->connectTimeout(3)->timeout(10)->asForm();

        try {
            $response = $resource === 'member'
                ? $http->post($resource, $params)
                : $http->get($resource, $params);
        } catch (ConnectionException) {
            throw new RuntimeException('Laposta is tijdelijk niet bereikbaar.');
        }

        // Never include member data or credentials in queue logs or CP errors.
        if (! $response->successful() || ! is_array($response->json($resource === 'member' ? 'member' : 'data'))) {
            $message = match ($response->status()) {
                401, 403 => 'Controleer de Laposta API-key en toegangsrechten.',
                429 => 'Te veel aanvragen bij Laposta. Probeer het later opnieuw.',
                default => 'Laposta kon de aanvraag niet verwerken (HTTP '.$response->status().').',
            };
            throw new RuntimeException($message, $response->status());
        }

        return $response->json();
    }
}
