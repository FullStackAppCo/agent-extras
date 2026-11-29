# Release Notes

## [Unreleased](https://github.com/FullStackAppCo/agent-extras/compare/v0.3.0...main)

## [v0.3.0](https://github.com/FullStackAppCo/agent-extras/compare/v0.2.0...v0.3.0) - 2026-11-29

* Added an agent review of the comments a commit adds by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/2
* Denied agents skipping the git hooks by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/2
* Failed the pre-commit hook when the comment review skill is missing by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/2
* Reviewed only the comments a commit adds in the pre-commit hook by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/4
* Defaulted the staged comment review to the staged PHP files by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/4
* Pointed the package URLs at GitHub #1 by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/5
* Moved CI from GitLab to GitHub Actions #1 by @jobyh in https://github.com/FullStackAppCo/agent-extras/pull/5

## [v0.2.0](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.7...v0.2.0) - 2026-10-30

* Shipped the pre-commit hook and added the check-psr4 composer script to the install command by @jobyh in https://gitlab.com/fullstackappco/agent-extras/-/merge_requests/4

## [v0.1.7](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.6...v0.1.7) - 2026-10-26

* Replaced a real email address in the test data with an example one by @jobyh in https://gitlab.com/fullstackappco/agent-extras/-/merge_requests/2
* Bumped rector-extras to 0.1.5 and added the test prefix rule to the stub and Rector config by @jobyh in https://gitlab.com/fullstackappco/agent-extras/-/merge_requests/3

## [v0.1.6](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.5...v0.1.6) - 2026-10-16

* Added a minimum code coverage check to CI by @jobyh in https://gitlab.com/fullstackappco/agent-extras/-/merge_requests/1

## [v0.1.5](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.4...v0.1.5) - 2026-10-16

* Published the configuration stubs with a config tag
* Added a changelog entry to the release skill
* Added the changelog

## [v0.1.4](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.3...v0.1.4) - 2026-10-15

* Configured the stub paths for the project type in the install command
* Published the skills with a skills tag
* Installed the skills when the project is not a Laravel application

## [v0.1.3](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.2...v0.1.3) - 2026-10-15

* Ran the commands through the Laravel Zero binary
* Added CI jobs that install the package into Laravel and Laravel Zero
* Registered validation when the host does not provide it
* Documented registering the provider in Laravel Zero

## [v0.1.2](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.1...v0.1.2) - 2026-10-15

* Enabled the git hooks in the install command
* Required the illuminate components instead of the framework

## [v0.1.1](https://github.com/FullStackAppCo/agent-extras/compare/v0.1.0...v0.1.1) - 2026-10-15

* Added the rector-extras repository before requiring dependencies

## [v0.1.0](https://github.com/FullStackAppCo/agent-extras/releases/tag/v0.1.0) - 2026-10-15

* Published the git hooks
* Added the release skill to the boost skills
* Added the install command
* Added the git hook entries to post-install-cmd in the install command
* Restored PHP 8.4 support
