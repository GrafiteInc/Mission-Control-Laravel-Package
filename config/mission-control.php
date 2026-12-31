<?php

return [
    /**
     * The environments you want to run Mission Control in.
     */
    'environments' => [
        'production',
    ],

    /**
     * The queues you want to monitor.
     */
    'queues' => [
        'default' => 'database',
        'sync' => 'sync',
    ],

    /**
     * Let Mission Control schedule its own commands, so your app's
     * Console Kernel doesn't have to. Each command takes a cron
     * expression, or false to skip it. Stats and dependencies
     * only run when your App\Actions\AppStats and
     * App\Actions\AppDependencies classes exist.
     */
    'schedule' => [
        'enabled' => env('MISSION_CONTROL_SCHEDULE', false),
        'output' => storage_path('logs/scheduler.log'),
        'commands' => [
            'report' => '*/5 * * * *',
            'queue' => '*/15 * * * *',
            'stats' => '0 9 * * *',
            'dependencies' => '0 * * * *',
            'virus-scan' => false,
            'code' => false,
            'reboot-required' => '0 */4 * * *',
        ],
    ],

    /**
     * The duration of seconds at which a DB query takes too long.
     */
    'query_threshold' => 5,

    /**
     * Notify Mission Control when queue jobs or scheduled tasks run too long.
     * Thresholds are in seconds. The cooldown is the number of minutes before
     * the same job or task can notify again (0 notifies every time).
     */
    'long_running' => [
        'jobs' => [
            'enabled' => env('MISSION_CONTROL_LONG_RUNNING_JOBS', true),
            'threshold' => env('MISSION_CONTROL_LONG_RUNNING_JOB_THRESHOLD', 60),
        ],
        'tasks' => [
            'enabled' => env('MISSION_CONTROL_LONG_RUNNING_TASKS', true),
            'threshold' => env('MISSION_CONTROL_LONG_RUNNING_TASK_THRESHOLD', 300),
        ],
        'cooldown' => 15,
    ],

    /**
     * Send an issue when a single visit's page load takes longer than this
     * many seconds. Set to null (the default) to turn it off. One visit's
     * timing mostly reflects the visitor's device and network, so use
     * log_traffic instead, which records load times on every visit.
     */
    'page_load_threshold' => env('MISSION_CONTROL_PAGE_LOAD_THRESHOLD', null),

    /**
     * Log JavaScript errors to Mission Control.
     */
    'log_javascript_errors' => false,

    /**
     * Log web traffic to Mission Control.
     */
    'log_traffic' => false,

    /**
     * Log the emails sent by your application to Mission Control.
     */
    'log_emails' => false,

    /**
     * Include the email bodies with the log. Mission Control encrypts
     * subjects, bodies, headers and recipients at rest, and purges
     * all email logs after 30 days.
     */
    'log_email_bodies' => true,

    /**
     * The maximum number of characters of each email body to send.
     */
    'email_body_limit' => 65536,

    /**
     * Send the email logs from an encrypted queued job, so that they do not
     * hold up whatever sends the email. This needs a running queue worker.
     * The connection and queue are your app's defaults when they are null.
     */
    'email_queue' => [
        'enabled' => env('MISSION_CONTROL_QUEUE_EMAILS', false),
        'connection' => env('MISSION_CONTROL_EMAIL_QUEUE_CONNECTION'),
        'queue' => env('MISSION_CONTROL_EMAIL_QUEUE'),
    ],

    /**
     * The log levels you wish to send to Mission Control.
     */
    'levels' => [
        'emergency',
        'alert',
        'critical',
        'error',
    ],

    /**
     * What each issue sends to Mission Control. Only a short list of common
     * request headers is sent, and the values of sensitive URL parameters and
     * input (passwords, tokens etc) are redacted. You can add to both lists.
     * Set source to false to leave out the code around an exception.
     */
    'issues' => [
        'headers' => [],
        'redact' => [],
        'source' => env('MISSION_CONTROL_ISSUE_SOURCE', true),
    ],

    /**
     * How reports are delivered. The timeout is the most seconds that sending
     * a report can take, including retries, and connect_timeout is for each
     * connection. Turn on defer to send the reports of web requests after
     * the response, so they never hold up a visitor.
     */
    'delivery' => [
        'timeout' => env('MISSION_CONTROL_TIMEOUT', 5),
        'connect_timeout' => env('MISSION_CONTROL_CONNECT_TIMEOUT', 2),
        'defer' => env('MISSION_CONTROL_DEFER', false),
    ],

    /**
     * The API token can be found
     * on your user API Tokens page. A token
     * is manditory for all calls to Mission Control.
     */
    'api_token' => env('MISSION_CONTROL_USER_TOKEN'),

    /**
     * The API key for your project can be found
     * on the setting page for your project. This key
     * is manditory for all calls to Mission Control.
     */
    'api_key' => env('MISSION_CONTROL_PROJECT_KEY'),

    /**
     * The UUID for your project can be found
     * on the setting page for your project. This key
     * is manditory for webhook calls to Mission Control.
     *
     * It is required for JavaScript error reporting!
     */
    'api_uuid' => env('MISSION_CONTROL_PROJECT_UUID'),

    /**
     * The URL for Mission Control. Custom domains are an option.
     */
    'url' => env('MISSION_CONTROL_URL', 'https://missioncontrolapp.io'),

    /**
     * Requests the firewall should skip, such as load balancer health checks.
     * Paths use Request::is() patterns. User agents are only trusted when the
     * request comes from a private IP (ex. an AWS load balancer node), so
     * Route 53 health checks should have their path added to except.
     */
    'firewall' => [
        'alias' => 'firewall',
        'except' => [
            'up',
        ],
        'health_check_user_agents' => [
            'ELB-HealthChecker',
        ],
    ],

    /**
     * Control your attack monitoring
     */
    'attacks' => [
        'xss' => [
            // Evil starting attributes
            '#(<[^>]+[\x00-\x20\"\'\/])(form|formaction|on\w*|xmlns|xlink:href)[^>]*>?#iUu',
            // javascript:, livescript:, vbscript:, mocha: protocols
            '!((java|live|vb)script|mocha|feed|data):(\w)*!iUu',
            '#-moz-binding[\x00-\x20]*:#u',
            // Unneeded tags
            '#</*(applet|meta|xml|blink|link|style|script|embed|object|iframe|frame|frameset|ilayer|layer|bgsound|title|base)[^>]*>?#i'
        ],
        'php' => [
            'bzip2://',
            'expect://',
            'glob://',
            'phar://',
            'php://',
            'ogg://',
            'rar://',
            'ssh2://',
            'zip://',
            'zlib://',
        ],
        'lfi' => [
            '#\.\/#is',
        ],
        'rfi' => [
            '#(http|ftp){1,1}(s){0,1}://.*#i',
        ],
    ]
];
