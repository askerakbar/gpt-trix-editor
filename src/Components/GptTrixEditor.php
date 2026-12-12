<?php

namespace AskerAkbar\GptTrixEditor\Components;

use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Str;
use Closure;

class GptTrixEditor extends RichEditor
{

    protected string $view = 'gpt-trix-editor::trix-editor';
    protected array | Closure $toolbarButtons = [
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

    protected function setUp(): void
    {
        parent::setUp();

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
                    $this->sendNotification(__('gpt-trix-editor::gpt-trix-editor.notification.success'), null, 'success');
                },
            ],
        ]);

    }

    /**
     * Send an editor action to OpenAI Chat Completions.
     */
    function sendGptRrequest($prompt = null,string $promptKey = 'run'): array
    {
        try {
            $promptPrefix = $this->getPrompt($promptKey);
            if (is_null($promptPrefix)) {
                return ['status' => false, 'message' => __('gpt-trix-editor::gpt-trix-editor.invalid_action')];
            }

            $model = config('gpt-trix-editor.model');
            if ($model === 'gpt-3.5-turbo-instruct') {
                $model = 'gpt-6-luna';
            }

            $instructionRole = Str::startsWith(Str::after($model, 'ft:'), ['gpt-3.5-', 'gpt-4'])
                ? 'system'
                : 'developer';

            $request = [
                'model' => $model,
                'messages' => [
                    ['role' => $instructionRole, 'content' => $promptPrefix],
                    ['role' => 'user', 'content' => (string) $prompt],
                ],
                'max_completion_tokens' => config('gpt-trix-editor.max_tokens'),
            ];

            if ($model === 'gpt-6-luna') {
                $request['reasoning_effort'] = 'none';
            }

            $result = OpenAI::chat()->create($request);
            $content = $result->choices[0]->message->content ?? null;

            if ($content === null || trim($content) === '') {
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
