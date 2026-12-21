<?php

namespace Devomo\Laposta;

use Devomo\Laposta\Jobs\SubscribeToLaposta;
use Illuminate\Routing\Router;
use Illuminate\Validation\Rule;
use RuntimeException;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Blueprint;
use Statamic\Forms\Connectors\Connector;
use Statamic\Support\VueComponent;

class LapostaConnector extends Connector
{
    protected static $title = 'Laposta';

    protected $developer = 'Devomo';

    protected $description = 'Voeg relaties toe aan een lijst in Laposta.';

    public function icon(): string
    {
        return strstr(file_get_contents(__DIR__.'/../resources/svg/icon.svg'), '<svg');
    }

    public function isConfigured(): bool
    {
        return filled(config('statamic-laposta.api_key'));
    }

    public function routes(Router $router): void
    {
        $router->get('fields/{list}', FieldsController::class)->name('fields');
    }

    private function formOptions(): array
    {
        return $this->form()->formFields()->fields()
            ->filter(fn ($field) => $field->fieldtype()->collectsValue() && $field->type() !== 'upload')
            ->map(fn ($field) => ['value' => $field->handle(), 'label' => $field->display() ?: $field->handle()])
            ->values()->all();
    }

    public function render(): VueComponent
    {
        try {
            $lists = app(LapostaClient::class)->lists();
        } catch (RuntimeException $e) {
            return VueComponent::render('laposta-connector', ['message' => $e->getMessage()]);
        }

        return VueComponent::render('laposta-connector', [
            ...$this->blueprintProps(),
            'lists' => $lists,
            'options' => $this->formOptions(),
            'fieldsUrl' => cp_route('forms.connect.laposta.fields', [$this->form()->handle(), 'LIST_ID']),
        ]);
    }

    public function blueprint(): \Statamic\Fields\Blueprint
    {
        return Blueprint::make()->setContents(['fields' => [
            ['handle' => 'list', 'field' => ['type' => 'text', 'validate' => ['required', 'alpha_dash:ascii']]],
            ['handle' => 'mapping', 'field' => ['type' => 'array', 'validate' => ['required', 'array']]],
        ]]);
    }

    protected function connectionRules(): array
    {
        $handles = array_column($this->formOptions(), 'value');

        return [
            'mapping.*' => ['string', Rule::in($handles)],
            'mapping' => Rule::forEach(function ($value, $attribute, $data, $row) {
                return ['required', 'array', function ($attribute, $mapping, $fail) use ($row) {
                    if (! is_string($row['list'] ?? null) || blank($row['list']) || ! is_array($mapping)) {
                        return;
                    }

                    try {
                        $fields = app(LapostaClient::class)->fields($row['list']);
                    } catch (RuntimeException $e) {
                        return $fail($e->getMessage());
                    }

                    if (! isset($mapping['email'])) {
                        return $fail('Koppel het e-mailadres.');
                    }

                    if (array_diff(array_keys($mapping), array_column($fields, 'key'))) {
                        return $fail('Controleer de koppelingen voor deze lijst.');
                    }

                    foreach ($fields as $field) {
                        if ($field['required'] && blank($mapping[$field['key']] ?? null)) {
                            $fail('Koppel het verplichte veld '.$field['label'].'.');
                        }
                    }
                }];
            }),
        ];
    }

    protected function job(Submission $submission, array $connection): ?object
    {
        $values = collect($connection['mapping'])
            ->map(fn ($handle) => $submission->data()->get($handle))
            ->reject(fn ($value) => blank($value))->all();

        if (! filter_var($values['email'] ?? null, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return new SubscribeToLaposta($connection['list'], request()->ip(), $values);
    }
}
