# GPT Trix Editor 🪄 

The GPT Trix Editor is a form field component for the Filament PHP framework that enhances the Trix editor with OpenAI GPT features.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/askerakbar/gpt-trix-editor.svg?style=flat-square)](https://packagist.org/packages/askerakbar/gpt-trix-editor)
[![Total Downloads](https://img.shields.io/packagist/dt/askerakbar/gpt-trix-editor.svg?style=flat-square)](https://packagist.org/packages/askerakbar/gpt-trix-editor)


Features:

### New - Call ChatGPT API on selected/highlighted text 👇

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/run-on-selected-text.gif" width="75%"/>

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/run.gif" width="75%"/>

<img src="https://raw.githubusercontent.com/askerakbar/gpt-trix-editor/main/demo/check-grammar.gif" width="75%"/>


## Installation

You can install the package via composer:

```bash
composer require askerakbar/gpt-trix-editor
```

## Quick Start

1. Publish the configuration files by running the following commands:

```bash
php artisan vendor:publish --provider="OpenAI\Laravel\ServiceProvider"
php artisan vendor:publish --tag="gpt-trix-editor-config"
php artisan vendor:publish --tag="gpt-trix-editor-translations"
```

2. Set your OpenAI API key in `.env` for the OpenAI Laravel client:
```env
OPENAI_API_KEY=YOUR_KEY
```

3. You can customize the toolbar prompts and output limit in `config/gpt-trix-editor.php`. Set `TRIX_GPT_MODEL` in `.env` to use a different text model that supports Chat Completions.
4. Run `php artisan config:clear` after changing config or environment values. If your deployment caches config, rebuild it with `php artisan config:cache`.

## OpenAI model and upgrade

Editor actions use Chat Completions. Each request sends the configured action prompt as an instruction and the whole editor content or selected text as a separate message. The default is the low-cost `gpt-6-luna` model with reasoning effort set to `none`. The existing `max_tokens` config value sets the Chat Completions `max_completion_tokens` limit, which includes any reasoning tokens. Requests omit `temperature` for compatibility across models. An API error or blank reply leaves the editor text intact. If you edit the document during a request, the editor keeps your edits and discards the reply. [OpenAI model documentation](https://developers.openai.com/api/docs/models/gpt-6-luna) · [Chat Completions reference](https://developers.openai.com/api/reference/resources/chat/subresources/completions/methods/create)

After updating the package:

1. Edit your existing `config/gpt-trix-editor.php` in place. If the `model` entry uses `gpt-3.5-turbo-instruct` as its fallback or literal value, change it to `env('TRIX_GPT_MODEL', 'gpt-6-luna')`. Keep your custom prompts and token limit. The old `temperature` entry can be removed.
2. If `.env` or your deployment environment sets `TRIX_GPT_MODEL=gpt-3.5-turbo-instruct`, remove the setting to use the default or change it to `TRIX_GPT_MODEL=gpt-6-luna`. Review other overrides for Chat Completions support and keep the model ID if it is compatible. The package also maps the retired default to `gpt-6-luna` at runtime for installations that still resolve the old model ID.
3. Run `php artisan config:clear` in the application. If your deployment caches config, run `php artisan config:cache` after the updated environment is in place.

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

From a clean Laravel 11 app with Filament 3, PHPUnit and this checkout installed as a Composer path dependency, run the suite from the app root. Leave `TRIX_GPT_MODEL` unset and use the package's default config. The tests use the OpenAI client fake and need no API key.

```bash
vendor/bin/phpunit /path/to/gpt-trix-editor/tests/OpenAiActionsTest.php
```

## Contribute / Report a bug / Security Vulnerabilities
If you would like to contriubte, please feel free to submit pull requests or open issues.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
