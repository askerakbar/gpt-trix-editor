# GPT Trix Editor 🪄 

The GPT Trix Editor adds AI writing actions to Filament's rich editor for the whole document or a text selection.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/askerakbar/gpt-trix-editor.svg?style=flat-square)](https://packagist.org/packages/askerakbar/gpt-trix-editor)
[![Total Downloads](https://img.shields.io/packagist/dt/askerakbar/gpt-trix-editor.svg?style=flat-square)](https://packagist.org/packages/askerakbar/gpt-trix-editor)


Features:

### Run AI actions on selected text

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/run-on-selected-text.gif" width="75%"/>

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/run.gif" width="75%"/>

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/check-grammar.gif" width="75%"/>


## Installation

| Editor version | Filament | Laravel | PHP |
| --- | --- | --- | --- |
| 3.x | 3.x, plus 5.12+ in the next release | 12.62+ or 13.15+ | 8.3+ |
| [2.x](https://github.com/askerakbar/gpt-trix-editor/tree/2.0.3) | 3.x | 10 or 11 | See the 2.x requirements |

```bash
composer require "askerakbar/gpt-trix-editor:^3.0"
```

For Laravel 10 or 11, install the OpenAI-based 2.x line with `composer require "askerakbar/gpt-trix-editor:^2.0.3"`.

The published 3.0.0 release supports Filament 3. Filament 5 support is available on the development branch and requires Filament 5.12 or later. After installing a build with Filament 5 support, run `php artisan filament:assets` to publish the toolbar module.

## Configure your provider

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

# Usage

Import the field component: 
```php
use AskerAkbar\GptTrixEditor\Components\GptTrixEditor;
```

You can use the GPT Trix Editor field component like any other field component:

```php
GptTrixEditor::make('content')->columnSpan('full');
```

The same field class and provider configuration work with Filament 3 and 5. Filament 3 uses the Trix toolbar and Filament 5 uses its native TipTap toolbar. On Filament 5, selected-text replies are inserted as text and inherit the selection's formatting. Whole-document actions can return rich HTML.

The GPT Tools menu is enabled by default. You can hide it for an individual field.

```php
GptTrixEditor::make('content')->disableToolbarButtons([
    'gptTools',
])->columnSpan('full');
```

## To do 
- ✅ Run the GPT actions on selected/highlighted text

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
