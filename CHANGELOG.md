# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [1.3.0] - 2026.12.08

### Added

- Added PHPUnit tests, PHPStan analysis and a GitHub Actions workflow.
- Tested up to PHP v8.5.

### Changed

- Updated minimum PHP version to `8.1`, which was already required by `monolog/monolog` v3.
- Simplified logging methods and improved performance when checking if a channel exists.
- Sorted `ChannelName` constants alphabetically.
- Updated documentation.

### Fixed

- Fixed `isChannel`, `getChannel` and `channel` matching channel names which are only loosely equal,
such as `1e2`, ` 100` or `100.0` for a channel named `100`, which caused a `TypeError` when the channel was used.
For these names, `isChannel` now returns `false`, and `getChannel` and `channel` now throw a `ChannelNotFoundException`.
Previously, `channel` accepted them, and the next logged event threw a `TypeError`.
- Fixed the current channel not being reset to the default channel when a logger throws an exception.
- Fixed `getChannels` returning numeric channel names as integers instead of strings.

## [1.2.0] - 2024.12.25

### Added

- Added `ACTIVITY`, `API` and `SYSTEM` to `ChannelName` class.

## [1.1.1] - 2024.12.23

### Added

- Tested up to PHP v8.4.
- Updated GitHub issue templates.

## [1.1.0] - 2023.08.16

### Added

- Added `ChannelName` class to provide consistency when referencing log channels.

## [1.0.0] - 2023.08.11

### Added

- Initial release.