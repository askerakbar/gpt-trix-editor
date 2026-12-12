<?php

namespace AskerAkbar\GptTrixEditor\Components;

use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Js;
use Livewire\Attributes\Renderless;

trait InteractsWithTipTap
{
    protected function usesTipTap(): bool
    {
        return class_exists(ToolbarButtonGroup::class);
    }

    protected function setUpTipTapTools(): void
    {
        $this->tools(fn (): array => array_map(
            fn (array $option): RichEditorTool => RichEditorTool::make('gpt-' . $option['key'])
                ->label($option['label'])
                ->icon('heroicon-o-sparkles')
                ->activeStyling(false)
                ->jsHandler(fn (): string => $this->getTipTapToolHandler($option)),
            $this->getOptions(),
        ));
    }

    public function getDefaultToolbarButtons(): array
    {
        return $this->usesTipTap()
            ? [...parent::getDefaultToolbarButtons(), ['gptTools']]
            : self::TRIX_TOOLBAR_BUTTONS;
    }

    public function getToolbarButtons(): array
    {
        $buttons = parent::getToolbarButtons();

        if (! $this->usesTipTap()) {
            return $buttons;
        }

        $toolNames = array_map(fn (array $option): string => 'gpt-' . $option['key'], $this->getOptions());
        $menu = ToolbarButtonGroup::make(__('gpt-trix-editor::gpt-trix-editor.button_title'), $toolNames)
            ->extraAttributes(['data-gpt-tools' => true])
            ->textualButtons()
            ->resolve($this->getTools());

        return array_map(
            fn (array $group): array => array_map(
                fn ($button) => $button === 'gptTools' ? $menu : $button,
                $group,
            ),
            $buttons,
        );
    }

    protected function hasToolbarButtonInItem(object $item, string $button): bool
    {
        if ($button === 'gptTools' && $item instanceof ToolbarButtonGroup && $item->getExtraAttributeBag()->has('data-gpt-tools')) {
            return $item->getResolvedButtons() !== [];
        }

        return $this->usesTipTap() && parent::hasToolbarButtonInItem($item, $button);
    }

    #[Exposed]
    #[Renderless]
    public function runTipTapAiAction(string $action, string $text): array
    {
        if (! $this->usesTipTap() || $this->isDisabled() || $this->isHidden() || ! $this->hasToolbarButton('gptTools')) {
            return ['status' => false, 'message' => __('gpt-trix-editor::gpt-trix-editor.invalid_action')];
        }

        if (trim($text) === '') {
            return ['status' => false, 'message' => __('gpt-trix-editor::gpt-trix-editor.notification.input_empty')];
        }

        return $this->sendGptRrequest($text, $action);
    }

    private function getTipTapToolHandler(array $option): string
    {
        $src = Js::from(FilamentAsset::getAlpineComponentSrc('gpt-tiptap-tools', 'askerakbar/gpt-trix-editor'))->toHtml();
        $settings = Js::from([
            'key' => $this->getKey(),
            'action' => $option['key'],
            'onSelected' => (bool) $option['on_selected'],
            'successTitle' => config('gpt-trix-editor.enable_notifications') ? __('gpt-trix-editor::gpt-trix-editor.notification.success') : null,
            'errorTitle' => __('gpt-trix-editor::gpt-trix-editor.notification.error'),
            'warningTitle' => __('gpt-trix-editor::gpt-trix-editor.notification.warning'),
            'emptyMessage' => __('gpt-trix-editor::gpt-trix-editor.notification.input_empty'),
            'emptyReplyMessage' => __('gpt-trix-editor::gpt-trix-editor.notification.empty_response'),
            'staleMessage' => __('gpt-trix-editor::gpt-trix-editor.notification.editor_changed'),
        ])->toHtml();

        return <<<JS
            ((editor, wire) => {
                if (!editor) return;
                const snapshot = editor.state;
                return import({$src}).then(({ runTipTapAiAction }) => runTipTapAiAction(editor, snapshot, wire, {$settings}));
            })(\$getEditor(), \$wire)
            JS;
    }
}
