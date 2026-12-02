# Mission Control Laravel Package

[![Build Status](https://github.com/GrafiteInc/Mission-Control-Laravel-Package/workflows/PHP%20Package%20Tests/badge.svg?branch=main)](https://github.com/GrafiteInc/Mission-Control-Laravel-Package/actions?query=workflow%3A%22PHP+Package+Tests%22)
[![Packagist](https://img.shields.io/packagist/dt/grafite/mission-control-laravel.svg)](https://packagist.org/packages/grafite/mission-control-laravel)
[![license](https://img.shields.io/github/license/mashape/apistatus.svg)](https://packagist.org/packages/grafite/mission-control-laravel)

**Mission Control Laravel Package** - Send data to Grafite's Mission Control system to stay in control of your applications.

Grafite's Mission Control is an elegant Application Performance Management system. Forget being inundated with hundreds of charts and complex configurations for CMS websites, custom E-commerce platforms etc. Utilize the simple user interface, with specific data for high demand moments. Get notifications within minutes of your system being overloaded, or high levels of errors being triggered. Set it up in less than 5 minutes with your next deployment, and take back your weekends.

## Requirements

1. PHP 8.2+

### Composer

```php
composer require grafite/mission-control-laravel
```

### Environment Variables

You need to add these variables to your environment. These will be the format for apps deployed with Laravel FORGE.

> Just remember you need to enable the logs on your server - see below for info

```
MISSION_CONTROL_USER_TOKEN={api_token}
MISSION_CONTROL_PROJECT_KEY={project_key}
MISSION_CONTROL_PROJECT_UUID={project_uuid} // required for JS error reporting
```

### Publishing Configuration
```php
php artisan vendor:publish --provider="Grafite\MissionControlLaravel\GrafiteMissionControlLaravelProvider"
```

## Blade Directives
You may wish to tap into the JavaScript error reporting feature. If so you need to do simply add the following to your header:

```
@missionControl
```

It will inject a JS error trace with an window listener for errors.

### Issues

By default Mission Control will log all exceptions and logs from any environment you specify in the config. You can disable this by removing all environments. Otherwise you can log things manually.

Issues lets you peak into your exceptions or any flagged messages you'd like to track. You can do so using the following methods:

```
use Grafite\MissionControlLaravel\Issue;

try {
    // do some code
} catch (Exception $e) {
    app(Issue::class)->exception($e);
}
```

Or if you just want to flag an potential issue or concern in your applicaiton:

```
use Grafite\MissionControlLaravel\Issue;

app(Issue::class)->log('Anything you want to say goes here', 'tag');
```

##### Tags

Tags can be any terminology you want, to help sort through your issues.

### Notify

You can easily give yourself tagged notifications for your applications throuh this handy service:

```
use Grafite\MissionControlLaravel\Notify;

app(Notify::class)->send('This is a title', 'info', 'This is a custom message');
```

### Long Running Jobs & Scheduled Tasks

Mission Control sends you a `warning` notification when a queued job attempt or a scheduled task runs longer than its threshold. This is on by default whenever Mission Control is enabled. Thresholds are in seconds:

```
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
```

The `cooldown` is the number of minutes before the same job class or scheduled task can notify again, so a job that is always slow won't flood your notifications. Set it to `0` to be notified every time.

On Laravel 13.40 and newer, the package uses the framework's `Queue::whenJobRunsLongerThan()` and `Schedule::whenTaskRunsLongerThan()` hooks. On older versions it times jobs and tasks with the queue and scheduler events instead. Failed or released job attempts and failed scheduled tasks are measured too. Tasks run with `runInBackground()` report no runtime, so they are not measured.

### Slow Page Loads

To track page speed, turn on `log_traffic`. It records the server response and load time for every visit, so you can look at real trends instead of one-off slow visits.

Each full page load counts as one visit. It's reported on the visitor's first interaction, or when they leave the page. Client-side navigations (Livewire `wire:navigate`, Turbo, Inertia) are not counted as separate visits. If your site sends a Content Security Policy, add your Mission Control URL to `connect-src`.

If you also want an issue when a single visit loads slowly, set a threshold in seconds. It's off by default:

```
MISSION_CONTROL_PAGE_LOAD_THRESHOLD=3
```

The browser script skips background and prerendered tabs and slow or data-saver connections. It reports each page at most once per browser session.

### Email Logging

Mission Control can keep a record of every email your application sends. Turn it on in the config:

```
'log_emails' => true,
```

Once enabled, the package listens for Laravel's `MessageSent` event and forwards the recipients, subject, bodies, headers, mailable and mailer to Mission Control. Bodies are included by default and capped at `email_body_limit` characters, you can leave them out entirely with:

```
'log_email_bodies' => false,
```

Mission Control encrypts the subject, bodies, headers and full recipient list at rest, so only the `to` and `from` addresses are searchable. All email logs are purged after 30 days.

Laravel only fires `MessageSent` for a successful delivery, so you can record a failed or queued email yourself:

```
use Grafite\MissionControlLaravel\Email;

app(Email::class)->send([
    'to' => ['user@example.com'],
    'subject' => 'Welcome aboard',
    'status' => 'failed',
    'error' => 'Connection refused',
]);
```

### Documents

Project documents, such as an incident response plan or an application rebuild process, can be generated from within your codebase (by you or an AI agent) and pushed to Mission Control. List the available document types and the project's existing documents with:

```
php artisan mission-control:documents
php artisan mission-control:documents --json
```

Push a document from a Markdown file, or pipe the content in:

```
php artisan mission-control:document "Incident Response Plan" --type=incident_response_plan --file=docs/mission-control/incident_response_plan.md
cat rebuild.md | php artisan mission-control:document "Application Rebuild Process" --type=application_rebuild_process
```

Pushing is an upsert: a document with the same title and type is updated rather than duplicated, or you can pass `--uuid=` to update a specific document. Content is treated as Markdown, add `--format=html` to send HTML.

You can also push a document in code. Unlike the logging helpers, this throws an exception when Mission Control rejects the document:

```
mission_control_document('Incident Response Plan', $markdown, 'incident_response_plan');
```

If your application uses [Laravel Boost](https://github.com/laravel/boost), the package ships a guideline and a `mission-control-documents` skill. Your agent learns the commands and how to generate each document type from your codebase, so you can ask it to "generate our Mission Control documents".

### Scheduling

Mission Control can schedule its own commands, so you don't need to add them to your app's Console Kernel. Just make sure Laravel's scheduler is running, then turn it on in your environment:

```
MISSION_CONTROL_SCHEDULE=true
```

Each command takes a cron expression, or `false` to skip it:

```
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
```

The `stats` and `dependencies` commands only run when your app has an `App\Actions\AppStats` or `App\Actions\AppDependencies` class. The `virus-scan` command needs ClamAV (see below), and the `code` command needs the dev scanners, so both are off by default.

The `reboot-required` command checks Ubuntu's `/var/run/reboot-required` file every 4 hours. When the file has content, it sends a `security:reboot` notification that lists the packages from `/var/run/reboot-required.pkgs`. If the file doesn't exist, the command does nothing, so it's safe to leave on for servers that aren't running Ubuntu.

> Upgrading? Remove the `mission-control:*` commands from your Console Kernel when you turn on scheduling, otherwise they'll run twice.

If you'd rather not use Laravel's scheduler, add the commands to your `CRONTAB`:

```
*/5 * * * * php /{app-path}/artisan mission-control:report
```

### Install ClamAV
```
sudo apt-get install clamav clamav-daemon mailutils -y
sudo service clamav-freshclam stop
sudo freshclam
```

Then turn on the `virus-scan` command in your schedule:

```
'virus-scan' => '0 1 * * *',
```

### Firewall

The package registers the `Firewall` middleware as `firewall`, so you can add it to your routes without touching your HTTP Kernel:

```
Route::middleware('firewall')->group(function () {
    // ...
});
```

You can rename the alias, or set it to `null` to skip it:

```
'firewall' => [
    'alias' => 'firewall',
],
```

#### Health Checks

The `Firewall` middleware skips load balancer health checks so they aren't treated as threats. By default it skips Laravel's `up` health route, and any request with an AWS `ELB-HealthChecker` user agent that comes from a private IP. You can adjust both in the config:

```
'firewall' => [
    'except' => [
        'up',
        'health/*',
    ],
    'health_check_user_agents' => [
        'ELB-HealthChecker',
    ],
],
```

Route 53 health checks come from public IPs, so add the path they check to `except`.

### PHPUnit Settings

Your tests may begin to fail, if this happens just add these environment variables to your `phpunit.xml` files. You can also add them directly to your CI tool of choice.

```
<env name="MISSION_CONTROL_USER_TOKEN" value="testing"/>
<env name="MISSION_CONTROL_PROJECT_KEY" value="testing"/>
```

## License
Mission Control PHP Package is open-sourced software licensed under the [MIT license](http://opensource.org/licenses/MIT)

### Bug Reporting and Feature Requests
Please add as many details as possible regarding submission of issues and feature requests

### Disclaimer
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
