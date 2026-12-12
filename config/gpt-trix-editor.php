<?php

return [

    /*
     * Choose a text provider configured in Laravel AI's config/ai.php.
     */
    'provider' => env('TRIX_GPT_PROVIDER', 'openai'),

    /*
     * OpenAI defaults to gpt-6-luna. Other providers use their SDK default
     * unless you set a model ID here.
     */
    'model' => env('TRIX_GPT_MODEL'),

    /*
     * Limit the number of output tokens using the provider's token settings.
     */
    'max_tokens' => 1000,


    /*
        If set to true, notifications will be enabled for successfull gpt api calls.
    */
    'enable_notifications'  => true,

    /*
    |
    | Prompt labels and propmpts that are currently listed on the dropdown menu
    |
    | for example: if the Text area content is "Write a poem about Space" and
    | when you click run, as default that content will be appended with the following and send to GPT
    | Complete the following text and return back with the same HTML : Write a poem about Space
    |
    |
    */

    'prompt-prefixes'   =>  [
        [
            'prefix_key'    => 'run',
            'prefix_label'  => 'prompt_prefixes.run',
            'prefix'        =>  'Complete the following and return the same HTML format:',
        ],
        [
            'prefix_key'    => 'run_on_selected_text',
            'prefix_label'  => 'prompt_prefixes.run_on_selected_text',
            'prefix'        => 'Complete the following and return the same HTML format:',
            'on_selected'  => true
        ],
        [
            'prefix_key'    => 'check_grammar',
            'prefix_label'  => 'prompt_prefixes.check_grammar',
            'prefix'        => 'Check only the grammar and return the same HTML format:',
        ],
        [
            'prefix_key'    => 'fix_grammar_on_selected_text',
            'prefix_label'  => 'prompt_prefixes.check_grammar_on_selected_text',
            'prefix'        => 'Fix the grammar and spelling issues and return the same HTML format without changes:',
            'on_selected'  => true
        ]
    ]


];
