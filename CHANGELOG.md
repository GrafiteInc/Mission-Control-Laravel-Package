# Change Log - Mission Control Laravel
All notable changes to this project will be documented in this file.
This project adheres to [Semantic Versioning](http://semver.org/).
----

## [v4.1.0] - 2026-12-31

### Docs
- document redaction, queued email logs, and queue counts

### Refactor
- update event listeners and remove performance route

### Fix
- run webhook in background and replace old snippets
- count failed jobs efficiently by exact queue names
- redact sensitive input and stop requesting RFI URLs

### Feature
- send email logs from a queued job

## [v4.0.0] - 2026-12-30

### Fix
- clear cooldown when notification is not sent
- pause lookups on outage and trust cached results
- return non-zero exit code when delivery fails

### Feature
- introduce ServiceFactory for configurable report delivery

### Chore
- update PHP, Laravel, and Mission Control requirements

## [v3.15.2] - 2026-12-23

### Fix
- require patched pint and phpunit releases

## [v3.15.1] - 2026-12-02

### Fix
- track visits that leave before page load

### Feature
- make slow page load threshold opt-in

## [v3.15.0] - 2026-11-27

### Feature
- add reboot-required notification command

## [v3.14.2] - 2026-11-20

### Test
- update long-running monitor event payloads

## [v3.14.1] - 2026-11-20

### Fix
- escape JS template literals in load time alert

## [v3.14.0] - 2026-11-20

### Docs
- document long-running jobs and tasks

### Test
- cover long-running monitor defaults and behavior

### Feature
- add long-running job/task monitoring

## [v3.13.0] - 2026-11-02

### Test(documents)
- add tests for document service and commands

### Docs(documents)
- document mission-control document commands

### Feat(documents)
- add document service and commands

## [v3.12.0] - 2026-10-30

### Feat
- add self-scheduling and firewall alias

## [v3.11.0] - 2026-10-28

### Feat(mission-control)
- improve traffic logging with bot detection

### Feat(firewall)
- skip health checks in firewall

### Feature
- email logging

## [v3.10.0] - 2026-07-23

### Feature
- performance improvements

### Refactor
- more accurate page load timing

## [v3.9.3] - 2026-07-09

### Feature
- performance improvements and tests

## [v3.9.2] - 2026-06-09

### Fix
- incorrect endpoint

## [v3.9.1] - 2026-06-05

### Fix
- dont need to know whats good
- bad naming

### Refactor
- better feedback

## [v3.9.0] - 2026-06-05

### Feature
- code analysis components

## [v3.8.1] - 2026-05-28

### Fix
- ssh logger isnt lining up

### Feature
- version updates

## [v3.8.0] - 2026-04-07

### Feature
- version updates

## [v3.7.7] - 2025-09-06

### Feature
- enhanced feedback for JS issues
- performance related page

## [v3.7.6] - 2025-05-09

### Chore
- Laravel 12 support

## [v3.7.5] - 2025-02-06

### Fixed
- Issue with missing array key

## [v3.7.4] - 2025-02-05

### Added
- Better metric for initiated jobs

## [v3.7.3] - 2025-02-05

### Fixed
- Issue with queue connections configuration

## [v3.7.2] - 2025-02-05

### Fixed
- Issue with prefixes on queue counts

## [v3.7.1] - 2025-02-05

### Added
- CLI for notifications

### Fixed
- Issue with queue names

## [v3.7.0] - 2025-01-28

### Added
- Stats & Dependencies commands
- New Queue metrics component

## [v3.6.1] - 2025-01-21

### Fixed
- Issue with request counts

## [v3.6.0] - 2024-08-19

### Changed
- Moved to JS modules

## [v3.5.3] - 2024-07-09

### Fixed
- Minor issue with ms vs s

## [v3.5.2] - 2024-07-09

### Changed
- Improved page load time process

## [v3.5.1] - 2024-06-24

### Fixed
- Minor JS bug with everything enabled

## [v3.5.0] - 2024-06-24

### Added
- New traffic monitoring

## [v3.4.0] - 2024-03-12

### Added
- Support for Laravel 11

## [v3.3.1] - 2024-01-08

### Fixed
- Small issue with logger

## [v3.3.0] - 2023-11-17

### Added
- New page load time warning

## [v3.2.1] - 2023-11-03

### Changed
- Wrapped in a new try/catch for logging

## [v3.2.0] - 2023-05-31

### Added
- CSP support
- Customizable threat monitoring

## [v3.1.3] - 2023-04-14

### Fixed
- Issue with consistency

## [v3.1.2] - 2023-04-09

### Fixed
- Broader use cases

## [v3.1.1] - 2023-04-09

### Fixed
- Timeout issue

## [v3.1.0] - 2023-04-09

### Added
- New SIEM tools

### Fixed
- Minor code issues

## [v3.0.4] - 2023-04-03

### Fixed
- Issue with missing checks
- Issue with SQLI
- Issue with XSS

## [v3.0.3] - 2023-04-03

### Fixed
- Some minor issues with the Firewall

## [v3.0.2] - 2023-04-02

### Fixed
- Issue with environments

## [v3.0.1] - 2023-04-02

### Fixed
- Missing IP address in AttackDetection

## [v3.0.0] - 2023-04-02

### Added
- Security tracking tools

### Fixed
- Test fails

## [v2.4.0] - 2023-03-04

### Added
- New Stats and Dependency feature

## [v2.3.1] - 2021-08-20

### Fixed
- Issue with sql bindings on query logs

## [v2.3.0] - 2021-06-10

### Added
- New ability to track long database queries

## [v2.2.0] - 2021-06-08

### Added
- JS error reporting

## [v2.1.2] - 2021-04-15

### Fixed
- Issue with forced null value

## [v2.1.1] - 2021-04-15

### Fixed
- Issue with null message or tag

## [v2.1.0] - 2021-04-15

### Added
- Helpers

### Changed
- Tags before messages

## [v2.0.2] - 2021-04-05

### Fixed
- Issue with log types

## [v2.0.1] - 2021-03-31

### Fixed
- Issue with errors if no keys set

## [v2.0.0] - 2021-03-25

### Changed
- Upgraded to MissionControl 2.0

## [v1.0.4] - 2018-10-30

### Fixed
- Issue with config publishing

## [v1.0.3] - 2018-08-28

### Fixed
- Corrected docs and config notes

## [v1.0.2] - 2018-08-28

### Fixed
- Fixed docs in config
- Added command to provider

## [v1.0.1] - 2018-08-28

### Fixed
- Fixed issue with the Laravel loading

## [v1.0.0] - 2018-08-24

### Added
- Initial build
