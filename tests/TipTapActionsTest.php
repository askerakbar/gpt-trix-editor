<?php

namespace AskerAkbar\GptTrixEditor\Tests;

use AskerAkbar\GptTrixEditor\Ai\EditorAgent;
use AskerAkbar\GptTrixEditor\Components\GptTrixEditor;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\TestCase;
use Laravel\Ai\Prompts\AgentPrompt;
use Livewire\Component;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

final class TipTapActionsTest extends TestCase
{
    public function test_selected_text_reaches_the_configured_action_through_the_schema(): void
    {
        config()->set('gpt-trix-editor.prompt-prefixes', [[
            'prefix_key' => 'rewrite',
            'prefix_label' => 'prompt_prefixes.run_on_selected_text',
            'prefix' => 'Rewrite in plain language.',
            'on_selected' => true,
        ]]);
        EditorAgent::fake(['better phrase']);

        $form = Livewire::test(TipTapEditorForm::class)->assertSee('Run on selected text');
        $initialContent = $form->get('data.content');
        $key = $form->instance()->form->getComponents()[0]->getKey();

        $form->call('callSchemaComponentMethod', $key, 'runTipTapAiAction', ['rewrite', 'old phrase'])
            ->assertReturned(['status' => true, 'message' => 'better phrase'])
            ->assertSet('data.content', $initialContent);

        EditorAgent::assertPrompted(fn (AgentPrompt $prompt): bool =>
            $prompt->prompt === 'old phrase' && $prompt->agent->instructions() === 'Rewrite in plain language.'
        );
        EditorAgent::assertPromptedTimes(1);
    }

    #[DataProvider('unavailableActions')]
    public function test_unavailable_actions_do_not_prompt_the_provider(string $mode, string $action, string $text, ?string $reason): void
    {
        EditorAgent::fake();

        $form = Livewire::test(TipTapEditorForm::class, ['mode' => $mode]);
        $initialContent = $form->get('data.content');
        $key = $form->instance()->form->getComponents(withHidden: true)[0]->getKey();

        $form->call('callSchemaComponentMethod', $key, 'runTipTapAiAction', [$action, $text])
            ->assertReturned($reason === null ? null : ['status' => false, 'message' => __("gpt-trix-editor::gpt-trix-editor.{$reason}")])
            ->assertSet('data.content', $initialContent);

        EditorAgent::assertNeverPrompted();
    }

    public static function unavailableActions(): array
    {
        return [
            'disabled field' => ['disabled', 'run', 'A draft', 'invalid_action'],
            'hidden field' => ['hidden', 'run', 'A draft', null],
            'hidden tools' => ['hide-tools', 'run', 'A draft', 'invalid_action'],
            'unknown action' => ['', 'unknown', 'A draft', 'invalid_action'],
            'empty selection' => ['', 'run_on_selected_text', " \n ", 'notification.input_empty'],
        ];
    }
}

final class TipTapEditorForm extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public array $data = [];

    public string $mode = '';

    public function mount(): void
    {
        $this->form->fill(['content' => '<p>Keep this, old phrase, and keep that.</p>']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            GptTrixEditor::make('content')
                ->disabled($this->mode === 'disabled')
                ->hidden($this->mode === 'hidden')
                ->disableToolbarButtons($this->mode === 'hide-tools' ? ['gptTools'] : []),
        ]);
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
