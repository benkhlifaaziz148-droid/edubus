<?php

// Copy this file to `config/llm.php` and fill in your provider details.
// IMPORTANT: do not commit real API keys to public repos.

return [
    // Provider type.
    // Supported: 'openai', 'openrouter' (both are OpenAI-compatible Chat Completions APIs)
    'provider' => 'openrouter',

    // OpenAI API key (or compatible provider key)
    'apiKey' => 'YOUR_API_KEY_HERE',

    // Model name.
    // OpenAI example: 'gpt-4o-mini'
    // OpenRouter example: 'openai/gpt-4o-mini'
    'model' => 'openai/gpt-4o-mini',

    // Base URL for the API.
    // OpenAI: https://api.openai.com
    // OpenRouter: https://openrouter.ai/api/v1
    'baseUrl' => 'https://openrouter.ai/api/v1',

    // (Optional, OpenRouter) attribution headers
    // 'siteUrl' => 'https://your-site.example',
    // 'appName' => 'EduBus Admin',

    // (Optional, OpenRouter) enable provider-side reasoning mode (if supported).
    // This does not display reasoning in the UI.
    // 'reasoning' => false,

    // Mode: 'auto' (llm if key exists), 'llm' (force), 'heuristic' (force)
    'mode' => 'auto',
];
