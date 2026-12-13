<?php

namespace AskerAkbar\GptTrixEditor\Components;

use AskerAkbar\GptTrixEditor\Ai\EditorAgent;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;

class GptTrixEditor extends RichEditor
{
    use InteractsWithTipTap;

    private const TRIX_TOOLBAR_BUTTONS = [
        'attachFiles',
        'blockquote',
        'bold',
        'bulletList',
        'codeBlock',
        'h2',
        'h3',
        'italic',
        'link',
        'orderedList',
        'strike',
        'undo',
        'redo',
        'gptTools'
    ];

    public $options = [];

    public function configure(): static
    {
        if (! $this->usesTipTap()) {
            $this->view('gpt-trix-editor::trix-editor');
            $this->toolbarButtons(self::TRIX_TOOLBAR_BUTTONS);
        }

        return parent::configure();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->usesTipTap()) {
            $this->setUpTipTapTools();

            return;
        }

        $this->options = $this->getOptions();

        $this->registerListeners([

            'gptTrixEditor::execute' => [
                function ($component, string $statePath, string $uuid, string $action = null ,$selectedText = ''): void {

                    if ($component->isDisabled() || $statePath !== $component->getStatePath()) {
                        return;
                    }

                    $livewire = $component->getLivewire();
                    $configPrompts  = optional(config('gpt-trix-editor'))['prompt-prefixes'];
                    $prompt        = collect($configPrompts)->where('prefix_key', $action)->first();
                    $onSelected = (bool) ($prompt['on_selected'] ?? false);
                    $textToSend = $onSelected ? $selectedText : $component->getState();
                    $updateEvent = $onSelected ? 'update-selected-content' : 'update-content';

                    if (trim((string) $textToSend) === '') {
                        $livewire->dispatch($updateEvent, statePath: $statePath);
                        $this->sendNotification(__('gpt-trix-editor::gpt-trix-editor.notification.warning'), __('gpt-trix-editor::gpt-trix-editor.notification.input_empty'), 'warning');
                        return;
                    }

                    $req = $this->sendGptRrequest($textToSend, $action);
                    $gptResponse = $req['message'];

                    if (!$req['status']) {
                        $livewire->dispatch($updateEvent, statePath: $statePath);
                        $this->sendNotification(__('gpt-trix-editor::gpt-trix-editor.notification.error'), $gptResponse, 'danger');
                        return;
                    }

                    $livewire->dispatch($updateEvent, statePath: $statePath, content: $gptResponse);
                },
            ],
        ]);

    }

    /**
     * Send an editor action through the configured Laravel AI provider.
     */
    public function sendGptRrequest($prompt = null, string $promptKey = 'run'): array
    {
        try {
            $promptPrefix = $this->getPrompt($promptKey);
            if (is_null($promptPrefix)) {
                return ['status' => false, 'message' => __('gpt-trix-editor::gpt-trix-editor.invalid_action')];
            }

            $provider = config('gpt-trix-editor.provider') ?? 'openai';
            $model = config('gpt-trix-editor.model');
            $model = filled($model) ? $model : null;
            $isOpenAi = config("ai.providers.{$provider}.driver", $provider) === 'openai';

            if ($isOpenAi && ($model === null || $model === 'gpt-3.5-turbo-instruct')) {
                $model = 'gpt-6-luna';
            }

            $agent = new EditorAgent(
                $promptPrefix,
                (int) (config('gpt-trix-editor.max_tokens') ?? 1000),
                $isOpenAi ? $model : null,
            );
            $content = $agent->prompt((string) $prompt, provider: $provider, model: $model)->text;

            if (trim($content) === '') {
                return ['status' => false, 'message' => __('gpt-trix-editor::gpt-trix-editor.notification.empty_response')];
            }

            return ['status' => true, 'message' => $content];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get options for the GPT Button Dropdown
     *
     * @return array
     */
    function getOptions():array
    {
        $prefixes = collect(config('gpt-trix-editor')['prompt-prefixes']);
        return $prefixes->map(function($value, $key) {
            return [
                'key'           => $value['prefix_key'],
                'label'         => __('gpt-trix-editor::gpt-trix-editor.' . $value['prefix_label']),
                'on_selected'   => isset($value['on_selected']) ? $value['on_selected'] : false
            ];
        })->all();
    }


    /**
     * Returns the prompt associated with the given key.
     *
     * @param string $promptKey The key of the prompt to retrieve.
     *
     * @return string|null The prompt associated with the given key, or null if not found.
     */
    function getPrompt(string $promptKey): ?string
    {
        $configPrompts = optional(config('gpt-trix-editor'))['prompt-prefixes'];
        if(is_null($configPrompts)){
            return null;
        }
        $prompt = collect($configPrompts)->where('prefix_key', $promptKey)->first();
        return $prompt ? $prompt['prefix'] : null;
    }



    /**
     * Sends a notification with the specified icon, color, body and type.
     *
     * @param string|null $icon
     * @param string $color
     * @param string $body
     * @param string $type
     */
    protected function sendNotification(?string $title, ?string $body, string $type = 'success'): void
    {
        if(config('gpt-trix-editor.enable_notifications') == false && $type == 'success'){
            return;
        }
        Notification::make()
            ->title($title)
            ->{$type}()
            ->body($body)
            ->send();
    }

}
