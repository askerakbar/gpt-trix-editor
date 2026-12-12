<?php

namespace AskerAkbar\GptTrixEditor\Tests;

use AskerAkbar\GptTrixEditor\Components\GptTrixEditor;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

final class AiActionsTest extends TestCase
{
    private const OPENAI_ENDPOINT = 'https://openai.example.test/v1/responses';

    private const ANTHROPIC_ENDPOINT = 'https://anthropic.example.test/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set([
            'ai.providers.openai.url' => 'https://openai.example.test/v1',
            'ai.providers.openai.key' => 'fixture-openai',
            'ai.providers.anthropic.url' => 'https://anthropic.example.test/v1',
            'ai.providers.anthropic.key' => 'fixture-anthropic',
        ]);

        Http::preventStrayRequests();
    }

    public function test_fresh_defaults_send_editor_instructions_and_text_to_openai(): void
    {
        Http::fake([self::OPENAI_ENDPOINT => Http::response($this->openAiReply('A better draft'))]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('A draft');

        self::assertSame(['status' => true, 'message' => 'A better draft'], $result);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool =>
            $request->url() === self::OPENAI_ENDPOINT
            && $request->hasHeader('Authorization', 'Bearer fixture-openai')
            && $request['model'] === 'gpt-6-luna'
            && $request['input'] === [
                ['role' => 'system', 'content' => 'Complete the following and return the same HTML format:'],
                ['role' => 'user', 'content' => [['type' => 'input_text', 'text' => 'A draft']]],
            ]
            && $request['max_output_tokens'] === 1000
            && $request['reasoning'] === ['effort' => 'none']
            && $request['store'] === false
            && ! isset($request['temperature'])
        );
    }

    public function test_published_config_using_the_retired_openai_default_still_works(): void
    {
        $config = config('gpt-trix-editor');
        unset($config['provider']);
        config()->set('gpt-trix-editor', array_replace($config, [
            'model' => 'gpt-3.5-turbo-instruct',
            'max_tokens' => 250,
            'temperature' => 0.4,
        ]));
        Http::fake([self::OPENAI_ENDPOINT => Http::response($this->openAiReply('New text'))]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('Old text');

        self::assertTrue($result['status']);
        Http::assertSent(fn (Request $request): bool =>
            $request['model'] === 'gpt-6-luna'
            && $request['max_output_tokens'] === 250
            && ! isset($request['temperature'])
        );
    }

    public function test_an_explicit_openai_model_keeps_its_own_reasoning_defaults(): void
    {
        config()->set('gpt-trix-editor.model', 'gpt-5.4-mini');
        Http::fake([self::OPENAI_ENDPOINT => Http::response($this->openAiReply('New text'))]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('Old text');

        self::assertTrue($result['status']);
        Http::assertSent(fn (Request $request): bool =>
            $request['model'] === 'gpt-5.4-mini'
            && ! isset($request['reasoning'])
        );
    }

    public function test_whole_editor_action_honors_an_anthropic_model_and_custom_prompt(): void
    {
        config()->set([
            'gpt-trix-editor.provider' => 'anthropic',
            'gpt-trix-editor.model' => 'claude-sonnet-5-5',
            'gpt-trix-editor.prompt-prefixes' => [[
                'prefix_key' => 'rewrite',
                'prefix_label' => 'prompt_prefixes.run',
                'prefix' => 'Rewrite in plain language.',
                'on_selected' => false,
            ]],
        ]);
        Http::fake([self::ANTHROPIC_ENDPOINT => Http::response($this->anthropicReply('<div>Rewritten note</div>'))]);

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'rewrite', 'old phrase')
            ->assertDispatched('update-content', statePath: 'data.content', content: '<div>Rewritten note</div>')
            ->assertNotDispatched('update-selected-content');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool =>
            $request->url() === self::ANTHROPIC_ENDPOINT
            && $request->hasHeader('x-api-key', 'fixture-anthropic')
            && $request['model'] === 'claude-sonnet-5-5'
            && $request['system'] === 'Rewrite in plain language.'
            && $request['messages'] === [[
                'role' => 'user',
                'content' => [['type' => 'text', 'text' => EditorForm::INITIAL_CONTENT]],
            ]]
            && $request['max_tokens'] === 1000
            && ! isset($request['reasoning'])
            && ! isset($request['store'])
        );
    }

    public function test_other_providers_can_use_their_sdk_default_model(): void
    {
        config()->set([
            'gpt-trix-editor.provider' => 'anthropic',
            'gpt-trix-editor.model' => null,
            'ai.providers.anthropic.models.text.default' => 'fixture-claude-default',
        ]);
        Http::fake([self::ANTHROPIC_ENDPOINT => Http::response($this->anthropicReply('New text'))]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('Old text');

        self::assertTrue($result['status']);
        Http::assertSent(fn (Request $request): bool => $request['model'] === 'fixture-claude-default');
    }

    public function test_an_openai_compatible_connection_uses_its_own_protocol_and_model(): void
    {
        $endpoint = 'https://gateway.example.test/v1/chat/completions';
        config()->set([
            'gpt-trix-editor.provider' => 'openai',
            'gpt-trix-editor.model' => 'custom/editor-model',
            'ai.providers.openai' => [
                'driver' => 'openai-compatible',
                'url' => 'https://gateway.example.test/v1',
                'key' => 'fixture-gateway',
            ],
        ]);
        Http::fake([$endpoint => Http::response([
            'id' => 'chat_fixture',
            'model' => 'custom/editor-model',
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Updated draft'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 2, 'total_tokens' => 7],
        ])]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('Original draft');

        self::assertSame(['status' => true, 'message' => 'Updated draft'], $result);
        Http::assertSent(fn (Request $request): bool =>
            $request->url() === $endpoint
            && $request->hasHeader('Authorization', 'Bearer fixture-gateway')
            && $request['model'] === 'custom/editor-model'
            && $request['max_tokens'] === 1000
            && ! isset($request['reasoning'])
            && ! isset($request['store'])
        );
    }

    public function test_selected_text_action_sends_only_the_selection(): void
    {
        Http::fake([self::OPENAI_ENDPOINT => Http::response($this->openAiReply('new phrase'))]);

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'run_on_selected_text', 'old phrase')
            ->assertDispatched('update-selected-content', statePath: 'data.content', content: 'new phrase')
            ->assertNotDispatched('update-content');

        Http::assertSent(fn (Request $request): bool => $request['input'][1] === [
            'role' => 'user',
            'content' => [['type' => 'input_text', 'text' => 'old phrase']],
        ]);
    }

    public function test_empty_selection_sends_no_request(): void
    {
        Http::fake();

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'run_on_selected_text', '')
            ->assertSet('data.content', EditorForm::INITIAL_CONTENT)
            ->assertDispatched('update-selected-content', fn (string $event, array $params): bool =>
                $params === ['statePath' => 'data.content']
            )
            ->assertNotDispatched('update-content');

        Http::assertNothingSent();
    }

    public function test_global_toolbar_configuration_can_disable_gpt_tools(): void
    {
        GptTrixEditor::configureUsing(
            fn (GptTrixEditor $editor) => $editor->disableToolbarButtons(['gptTools']),
            function (): void {
                $editor = GptTrixEditor::make('content');

                self::assertFalse($editor->hasToolbarButton('gptTools'));
                self::assertTrue($editor->hasToolbarButton('bold'));
            },
        );
    }

    #[DataProvider('unsuccessfulReplies')]
    public function test_failure_releases_the_toolbar_without_replacing_text(string $kind): void
    {
        $reply = match ($kind) {
            'error' => Http::response(['error' => ['type' => 'invalid_request_error', 'message' => 'Simulated API error']], 400),
            'no output' => Http::response(['status' => 'completed', 'output' => []]),
            'missing text' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => []]]]),
            'blank content' => Http::response($this->openAiReply(" \n ")),
        };
        Http::fake([self::OPENAI_ENDPOINT => $reply]);

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'run_on_selected_text', 'old phrase')
            ->assertSet('data.content', EditorForm::INITIAL_CONTENT)
            ->assertDispatched('update-selected-content', fn (string $event, array $params): bool =>
                $params === ['statePath' => 'data.content']
            )
            ->assertNotDispatched('update-content');

        Http::assertSentCount(1);
    }

    public static function unsuccessfulReplies(): array
    {
        return [
            'API error' => ['error'],
            'no output' => ['no output'],
            'missing message text' => ['missing text'],
            'blank message text' => ['blank content'],
        ];
    }

    private function openAiReply(string $text): array
    {
        return [
            'id' => 'resp_fixture',
            'status' => 'completed',
            'model' => 'gpt-6-luna',
            'output' => [[
                'type' => 'message',
                'role' => 'assistant',
                'content' => [['type' => 'output_text', 'text' => $text]],
            ]],
            'usage' => ['input_tokens' => 5, 'output_tokens' => 2, 'total_tokens' => 7],
        ];
    }

    private function anthropicReply(string $text): array
    {
        return [
            'id' => 'msg_fixture',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-sonnet-5-5',
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 5, 'output_tokens' => 2],
        ];
    }
}

final class EditorForm extends Component implements HasForms
{
    use InteractsWithForms;

    public const INITIAL_CONTENT = '<div>Keep this, old phrase, and keep that.</div>';

    public array $data = [];

    public function mount(): void
    {
        $this->form->fill(['content' => self::INITIAL_CONTENT]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([GptTrixEditor::make('content')])->statePath('data');
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
