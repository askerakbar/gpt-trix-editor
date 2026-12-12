<?php

namespace AskerAkbar\GptTrixEditor\Tests;

use AskerAkbar\GptTrixEditor\Components\GptTrixEditor;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Illuminate\Foundation\Testing\TestCase;
use Livewire\Component;
use Livewire\Livewire;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class OpenAiActionsTest extends TestCase
{
    public function test_fresh_defaults_use_chat_completions(): void
    {
        $fake = OpenAI::fake([$this->response('A better draft')]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('A draft');

        self::assertSame(['status' => true, 'message' => 'A better draft'], $result);
        $fake->assertSent(Chat::class, fn (string $method, array $request): bool => $method === 'create' && $request === [
            'model' => 'gpt-6-luna',
            'messages' => [
                ['role' => 'developer', 'content' => 'Complete the following and return the same HTML format:'],
                ['role' => 'user', 'content' => 'A draft'],
            ],
            'max_completion_tokens' => 1000,
            'reasoning_effort' => 'none',
        ]);
    }

    public function test_published_config_using_the_retired_default_still_works(): void
    {
        config()->set([
            'gpt-trix-editor.model' => 'gpt-3.5-turbo-instruct',
            'gpt-trix-editor.max_tokens' => 250,
            'gpt-trix-editor.temperature' => 0.4,
        ]);
        $fake = OpenAI::fake([$this->response('New text')]);

        $result = GptTrixEditor::make('content')->sendGptRrequest('Old text');

        self::assertTrue($result['status']);
        $fake->assertSent(Chat::class, fn (string $method, array $request): bool =>
            $request['model'] === 'gpt-6-luna'
            && $request['max_completion_tokens'] === 250
            && ! array_key_exists('temperature', $request)
            && ! array_key_exists('max_tokens', $request)
        );
    }

    public function test_whole_editor_action_preserves_the_model_override_and_custom_prompt(): void
    {
        config()->set([
            'gpt-trix-editor.model' => 'gpt-5.4-mini',
            'gpt-trix-editor.prompt-prefixes' => [[
                'prefix_key' => 'rewrite',
                'prefix_label' => 'prompt_prefixes.run',
                'prefix' => 'Rewrite in plain language.',
                'on_selected' => false,
            ]],
        ]);
        $fake = OpenAI::fake([$this->response('<div>Rewritten note</div>')]);

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'rewrite', 'old phrase')
            ->assertDispatched('update-content', statePath: 'data.content', content: '<div>Rewritten note</div>')
            ->assertNotDispatched('update-selected-content');

        $fake->assertSent(Chat::class, fn (string $method, array $request): bool => $request === [
            'model' => 'gpt-5.4-mini',
            'messages' => [
                ['role' => 'developer', 'content' => 'Rewrite in plain language.'],
                ['role' => 'user', 'content' => EditorForm::INITIAL_CONTENT],
            ],
            'max_completion_tokens' => 1000,
        ]);
    }

    public function test_selected_text_action_sends_only_the_selection(): void
    {
        $fake = OpenAI::fake([$this->response('new phrase')]);

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'run_on_selected_text', 'old phrase')
            ->assertDispatched('update-selected-content', statePath: 'data.content', content: 'new phrase')
            ->assertNotDispatched('update-content');

        $fake->assertSent(Chat::class, fn (string $method, array $request): bool => $request['messages'][1] === [
            'role' => 'user', 'content' => 'old phrase',
        ]);
    }

    public function test_empty_selection_sends_no_request(): void
    {
        $fake = OpenAI::fake();

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'run_on_selected_text', '')
            ->assertSet('data.content', EditorForm::INITIAL_CONTENT)
            ->assertDispatched('update-selected-content', fn (string $event, array $params): bool =>
                $params === ['statePath' => 'data.content']
            )
            ->assertNotDispatched('update-content');

        $fake->assertNothingSent();
    }

    #[DataProvider('unsuccessfulReplies')]
    public function test_failure_releases_the_toolbar_without_replacing_text(string $kind): void
    {
        $reply = match ($kind) {
            'error' => new RuntimeException('Simulated API error'),
            'no choices' => $this->response(null, hasChoice: false),
            'null content' => $this->response(null),
            'blank content' => $this->response(" \n "),
        };
        $fake = OpenAI::fake([$reply]);

        Livewire::test(EditorForm::class)
            ->call('dispatchFormEvent', 'gptTrixEditor::execute', 'data.content', 'data.content', 'run_on_selected_text', 'old phrase')
            ->assertSet('data.content', EditorForm::INITIAL_CONTENT)
            ->assertDispatched('update-selected-content', fn (string $event, array $params): bool =>
                $params === ['statePath' => 'data.content']
            )
            ->assertNotDispatched('update-content');

        $fake->assertSent(Chat::class, 1);
    }

    public static function unsuccessfulReplies(): array
    {
        return [
            'API error' => ['error'],
            'no choices' => ['no choices'],
            'null message content' => ['null content'],
            'blank message content' => ['blank content'],
        ];
    }

    private function response(?string $content, bool $hasChoice = true): CreateResponse
    {
        $choice = [
            'index' => 0,
            'message' => ['role' => 'assistant', 'content' => $content],
            'finish_reason' => 'stop',
        ];

        return CreateResponse::from([
            'id' => 'chatcmpl-fixture',
            'object' => 'chat.completion',
            'created' => 1,
            'model' => 'gpt-6-luna',
            'choices' => $hasChoice ? [$choice] : [],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 2, 'total_tokens' => 7],
        ], CreateResponse::fakeResponseMetaInformation());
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
