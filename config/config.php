<?php
declare(strict_types=1);

/**
 * Config resolver. Loads .env (via phpdotenv if present) and returns typed values.
 */

use HumanAI\Core\Env;

return [
    'app' => [
        'name'  => Env::get('APP_NAME', 'Human AI'),
        'env'   => Env::get('APP_ENV', 'local'),
        'debug' => Env::bool('APP_DEBUG', true),
        'url'   => rtrim((string) Env::get('APP_URL', 'http://localhost/humanAI/public'), '/'),
        'key'   => Env::get('APP_KEY', 'change-me'),
    ],
    'db' => [
        'host'     => Env::get('DB_HOST', '127.0.0.1'),
        'port'     => (int) Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_DATABASE', 'humanai'),
        'username' => Env::get('DB_USERNAME', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
        'charset'  => 'utf8mb4',
    ],
    'llm' => [
        'provider' => Env::get('LLM_PROVIDER', 'openai'),
        'model'    => Env::get('LLM_MODEL', 'gpt-4o-mini'),
        'openai_key'      => Env::get('OPENAI_API_KEY', ''),
        'openai_base_url' => Env::get('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'anthropic_key'   => Env::get('ANTHROPIC_API_KEY', ''),
    ],
    'citations' => [
        'crossref_mailto' => Env::get('CROSSREF_MAILTO', ''),
        'openalex_mailto' => Env::get('OPENALEX_MAILTO', ''),
        'semantic_scholar_key' => Env::get('SEMANTIC_SCHOLAR_API_KEY', ''),
    ],
    'plagiarism' => [
        'provider' => Env::get('PLAGIARISM_PROVIDER', 'copyleaks'),
        'copyleaks_email'   => Env::get('COPYLEAKS_EMAIL', ''),
        'copyleaks_api_key' => Env::get('COPYLEAKS_API_KEY', ''),
        'turnitin_base_url' => Env::get('TURNITIN_TCA_BASE_URL', ''),
        'turnitin_api_key'  => Env::get('TURNITIN_TCA_API_KEY', ''),
        'turnitin_name'     => Env::get('TURNITIN_TCA_INTEGRATION_NAME', ''),
    ],
];
