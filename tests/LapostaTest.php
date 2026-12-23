<?php

namespace WiegertSchouten\Laposta\Tests;

use WiegertSchouten\Laposta\LapostaClient;
use WiegertSchouten\Laposta\ServiceProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Statamic\Facades\Form;
use Statamic\Facades\FormConnector;
use Statamic\Testing\AddonTestCase;

class LapostaTest extends AddonTestCase
{
    protected string $addonServiceProvider = ServiceProvider::class;

    public function test_connector_uses_english_and_dutch_translations(): void
    {
        $connector = $this->connector();
        app()->setLocale('en');
        $this->assertSame('Add contacts to a Laposta list.', $connector->description());
        app()->setLocale('nl');
        $this->assertSame('Voeg relaties toe aan een lijst in Laposta.', $connector->description());
        $this->assertSame(array_keys(__('statamic-laposta::messages', [], 'en')), array_keys(__('statamic-laposta::messages')));
    }


    protected function setUp(): void
    {
        parent::setUp();
        config(['statamic-laposta.api_key' => 'test-key']);
        Http::preventStrayRequests();
    }

    private function connector()
    {
        $form = Form::make('signup')->formFields(['sections' => [['fields' => [
            ['handle' => 'mail', 'field' => ['type' => 'email']],
            ['handle' => 'name', 'field' => ['type' => 'short_answer']],
        ]]]]);

        return FormConnector::find('laposta')->forForm($form);
    }

    public function test_list_and_mapping_validation_and_roundtrip(): void
    {
        Http::fake([
            '*/list' => Http::response(['data' => [['list' => ['list_id' => 'abc', 'name' => 'Nieuws']]]]),
            '*/field?list_id=abc' => Http::response(['data' => [
                ['field' => ['is_email' => true, 'name' => 'E-mail']],
                ['field' => ['is_email' => false, 'custom_name' => 'naam', 'name' => 'Naam', 'required' => true]],
            ]]),
        ]);
        $this->assertSame([['value' => 'abc', 'label' => 'Nieuws']], app(LapostaClient::class)->lists());
        $connector = $this->connector();
        $row = ['list' => 'abc', 'mapping' => ['email' => 'mail', 'naam' => 'name']];
        $rules = $connector->rules();
        $this->assertSame([], Validator::make([$row], $rules)->errors()->all());
        $this->assertSame($row['mapping'], $connector->preProcess($connector->process([$row]))[0]['mapping']);
        foreach ([[], ['email' => 'mail'], ['naam' => 'name'], ['email' => 'unknown', 'naam' => 'name'], $row['mapping'] + ['old' => 'mail']] as $invalid) {
            $this->assertTrue(Validator::make([['list' => 'abc', 'mapping' => $invalid]], $rules)->fails());
        }
    }

    public function test_only_mapped_values_are_sent_and_unsubscribes_are_respected(): void
    {
        Http::fake(['*/member' => Http::response(['member' => ['state' => 'active']])]);
        $connector = $this->connector();
        $row = ['list' => 'abc', 'mapping' => ['email' => 'mail', 'naam' => 'name']];
        $submission = $connector->form()->makeSubmission()->data(['mail' => 'test@example.org', 'name' => 'Test', 'other' => 'private']);
        $jobs = $connector->setConnections([$row, $row + ['enabled' => false]])->finalized($submission);
        $this->assertCount(1, $jobs);
        $jobs[0]->handle(app(LapostaClient::class));
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-key:'))
            && $request['email'] === 'test@example.org'
            && $request['custom_fields'] === ['naam' => 'Test']
            && $request['options'] === ['upsert' => 'true', 'suppress_reactivation' => 'true']);
    }

    public function test_missing_key_and_invalid_credentials(): void
    {
        config(['statamic-laposta.api_key' => null]);
        $this->assertFalse($this->connector()->isConfigured());
        Http::assertNothingSent();
        config(['statamic-laposta.api_key' => 'invalid']);
        Http::fake(['*' => Http::response([], 401)]);
        $this->expectExceptionCode(401);
        app(LapostaClient::class)->lists();
    }

    public function test_temporary_failure_can_be_retried_without_exposing_response_data(): void
    {
        Http::fakeSequence()->push(['error' => 'private'], 503)->push(['member' => ['state' => 'active']]);
        $connector = $this->connector()->setConnections([['list' => 'abc', 'mapping' => ['email' => 'mail']]]);
        $submission = $connector->form()->makeSubmission()->data(['mail' => 'invalid']);
        $this->assertSame([], $connector->finalized($submission));
        $submission->data(['mail' => 'test@example.org']);
        $job = $connector->finalized($submission)[0];
        $client = app(LapostaClient::class);

        try {
            $job->handle($client);
            $this->fail('Expected a retryable failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame(503, $exception->getCode());
            $this->assertStringNotContainsString('private', $exception->getMessage());
        }

        $job->handle($client);
        Http::assertSentCount(2);
    }
}
