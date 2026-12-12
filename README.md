# GPT Trix Editor 🪄 

The GPT Trix Editor is a form field component for the Filament PHP framework that adds AI writing actions for the whole document or a text selection.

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
| 3.x | 3.x | 12.62+ or 13.15+ | 8.3+ |
| [2.x](https://github.com/askerakbar/gpt-trix-editor/tree/2.0.3) | 3.x | 10 or 11 | See the 2.x requirements |

```bash
composer require "askerakbar/gpt-trix-editor:^3.0"
```

For Laravel 10 or 11, install the OpenAI-based 2.x line with `composer require "askerakbar/gpt-trix-editor:^2.0.3"`.

## Configure your provider

Set the provider and its credentials in the application's environment. OpenAI is the default and uses `gpt-6-luna` if `TRIX_GPT_MODEL` is unset.

```dotenv
TRIX_GPT_PROVIDER=openai
OPENAI_API_KEY=YOUR_KEY
```

To use Anthropic, for example:

```dotenv
TRIX_GPT_PROVIDER=anthropic
TRIX_GPT_MODEL=claude-sonnet-5-5
ANTHROPIC_API_KEY=YOUR_KEY
```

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

By default, the GPT Toolbar Button is enabled in the GP Trix Editor. However, if you want to disable it, you can do so like this:

```php
GptTrixEditor::make('content')->disableToolbarButtons([
    'gptTools',
])->columnSpan('full');
```

## To do 
- ✅ Run the GPT actions on selected/highlighted text

## Regression tests

Run `npm test` with Node.js 18 or later to check the toolbar's selection handling.

From a configured Laravel 12 or 13 app with Filament 3, PHPUnit and this checkout installed as a Composer path dependency, run the suite from the app root. Use the editor's default config. The tests fake provider HTTP responses and need no API keys.

```bash
vendor/bin/phpunit /path/to/gpt-trix-editor/tests/AiActionsTest.php
```

## Contribute / Report a bug / Security Vulnerabilities
If you would like to contriubte, please feel free to submit pull requests or open issues.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
