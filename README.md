# GPT Trix Editor 🪄

The GPT Trix Editor adds AI writing actions to Filament's rich editor for the whole document or a text selection.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/askerakbar/gpt-trix-editor.svg?style=flat-square)](https://packagist.org/packages/askerakbar/gpt-trix-editor)
[![Total Downloads](https://img.shields.io/packagist/dt/askerakbar/gpt-trix-editor.svg?style=flat-square)](https://packagist.org/packages/askerakbar/gpt-trix-editor)


[Watch the 19-second Filament 5 demo](https://github.com/askerakbar/gpt-trix-editor/pull/22#issuecomment-7648355999) to see GPT Tools correct selected text, preserve bold formatting, undo the edit, and save a whole-document reply.

## Installation

### Quick start

Install the package in your Laravel application and publish the Filament assets.

```bash
composer require "askerakbar/gpt-trix-editor:^3.1"
php artisan filament:assets
```

Add the [settings for your provider](#configure-your-provider) to `.env` and run `php artisan config:clear`. Then add the field to your Filament form.

```php
use AskerAkbar\GptTrixEditor\Components\GptTrixEditor;

GptTrixEditor::make('content')->columnSpan('full');
```

Open **GPT Tools** in the editor. Choose **Run** for the whole document, or highlight text and choose **Run on selected text**.

## Compatibility

| Editor version | Filament | Laravel | PHP |
| --- | --- | --- | --- |
| 3.1+ | 3.2+ or 5.12+ | 12.62+ or 13.15+ | 8.3+ |
| 3.0.x | 3.2+ | 12.62+ or 13.15+ | 8.3+ |
| [2.x](https://github.com/askerakbar/gpt-trix-editor/tree/2.0.3) | 3.2+ | 10 or 11 | See the 2.x requirements |

For Laravel 10 or 11, install the OpenAI-based 2.x line with `composer require "askerakbar/gpt-trix-editor:^2.0.3"`.

## Configure your provider

The editor sends the selected text or the whole document to the configured provider, depending on the action you choose.

Choose one of the following blocks for your Laravel application's `.env`. Replace the API key placeholder with a key from the selected provider. Update both `TRIX_GPT_PROVIDER` and `TRIX_GPT_MODEL` when switching.

If you published `config/gpt-trix-editor.php` and set a literal provider or model there, use these entries to make them configurable through `.env`:

```php
'provider' => env('TRIX_GPT_PROVIDER', 'openai'),
'model' => env('TRIX_GPT_MODEL'),
```

### OpenAI

OpenAI is the default provider. It uses `gpt-6-luna` if you omit `TRIX_GPT_MODEL`. [OpenAI model documentation](https://developers.openai.com/api/docs/models/gpt-6-luna)

```dotenv
TRIX_GPT_PROVIDER=openai
TRIX_GPT_MODEL=gpt-6-luna
OPENAI_API_KEY=YOUR_OPENAI_API_KEY
```

### Claude (Anthropic)

```dotenv
TRIX_GPT_PROVIDER=anthropic
TRIX_GPT_MODEL=claude-sonnet-5-5
ANTHROPIC_API_KEY=YOUR_ANTHROPIC_API_KEY
```

### Gemini

```dotenv
TRIX_GPT_PROVIDER=gemini
TRIX_GPT_MODEL=gemini-3.1-flash-lite
GEMINI_API_KEY=YOUR_GEMINI_API_KEY
```

### Local Ollama

With Ollama running, pull the model. [Ollama model library](https://ollama.com/library/llama3.2:3b)

```bash
ollama pull llama3.2:3b
```

```dotenv
TRIX_GPT_PROVIDER=ollama
TRIX_GPT_MODEL=llama3.2:3b
OLLAMA_URL=http://127.0.0.1:11434
```

The local Ollama server works without an API key. Use its base URL because the SDK adds `/api/chat`. If Laravel runs in Docker and Ollama is a separate Compose service named `ollama`, use `OLLAMA_URL=http://ollama:11434`.

### Apply the changes

Run `php artisan config:clear` after editing `.env`. If your deployment uses cached configuration, run `php artisan config:cache` to rebuild it.

`TRIX_GPT_PROVIDER` accepts a text provider configured by the Laravel AI SDK. Set `TRIX_GPT_MODEL` to a model ID accepted by that provider or omit it to use the default. For custom connections, publish the SDK config with `php artisan vendor:publish --tag=ai-config` and configure a provider in `config/ai.php`. The SDK includes an `openai-compatible` driver for Chat Completions endpoints, which requires an explicit model or a provider default in `config/ai.php`. [Laravel AI SDK provider configuration](https://laravel.com/docs/13.x/ai-sdk#configuration)

You can publish the editor config with `php artisan vendor:publish --tag=gpt-trix-editor-config` to customize action prompts and the `max_tokens` output limit. Failed requests and empty replies leave the editor text intact.

## Upgrade from 2.x

1. Upgrade to PHP 8.3 or later. Update the application's Laravel and editor requirements together so Composer can replace 2.x as part of the Laravel upgrade. Follow the Laravel upgrade guide for the other application changes. [Laravel 12](https://laravel.com/docs/12.x/upgrade) · [Laravel 13](https://laravel.com/docs/13.x/upgrade)
2. Keep your published `config/gpt-trix-editor.php` and edit it in place. Add `'provider' => env('TRIX_GPT_PROVIDER', 'openai')` and use `'model' => env('TRIX_GPT_MODEL')` for environment-based model selection. Keep your custom prompts, literal model overrides, and token limit. Remove any retired `gpt-3.5-turbo-instruct` setting to use the OpenAI default.
3. Move any custom connection settings from `config/openai.php` to the SDK's `config/ai.php`. The SDK reads `OPENAI_API_KEY` and sends OpenAI text requests through the Responses API. Verify explicit OpenAI model IDs against that API. Choose the provider and model together when switching providers.
4. Run `php artisan filament:assets` and `php artisan config:clear`. If the deployment caches config, rebuild it with `php artisan config:cache`.

## Usage

The same field class and provider configuration work with Filament 3 and 5. Filament 3 uses the Trix toolbar and Filament 5 uses its native TipTap toolbar. On Filament 5, selected-text replies are inserted as text and inherit the selection's formatting. Whole-document actions can return rich HTML.

The GPT Tools menu is enabled by default. You can hide it for an individual field.

```php
GptTrixEditor::make('content')->disableToolbarButtons([
    'gptTools',
])->columnSpan('full');
```

On Filament 3, the Trix toolbar looks like this.

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/run-on-selected-text.gif" alt="Filament 3 Trix toolbar applying a GPT action to selected text" width="75%"/>

## Troubleshooting

- **GPT Tools is missing.** Check that the form uses `GptTrixEditor` and that its toolbar configuration includes `gptTools`. Run `php artisan filament:assets` after installing or upgrading, then reload the form.
- **The editor still uses the old provider or model.** Run `php artisan config:clear` and rebuild the config cache if your deployment uses one. Check your published `config/gpt-trix-editor.php` for literal values that override `TRIX_GPT_PROVIDER` or `TRIX_GPT_MODEL`.
- **Laravel cannot reach Ollama from Docker.** If both services run in the same Compose network, set `OLLAMA_URL` to the Ollama service name and port, such as `http://ollama:11434`. Use the [base URL](#local-ollama) and confirm the configured model is installed on that Ollama server.
- **A selected-text action does nothing.** Highlight text inside the editor before opening GPT Tools. An empty selection, an empty reply, or a failed request leaves the editor content intact.

## Regression tests

Run `npm test` with Node.js 18 or later to check the toolbar's selection handling.

From a configured Laravel 12 or 13 app with PHPUnit and this checkout installed as a Composer path dependency, run the suite for your Filament version from the app root. Use the editor's default config. The tests fake provider responses and need no API keys.

```bash
# Filament 3
vendor/bin/phpunit /path/to/gpt-trix-editor/tests/AiActionsTest.php

# Filament 5.12+
vendor/bin/phpunit /path/to/gpt-trix-editor/tests/TipTapActionsTest.php
```

## Contribute / Report a bug / Security Vulnerabilities
If you would like to contriubte, please feel free to submit pull requests or open issues.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
