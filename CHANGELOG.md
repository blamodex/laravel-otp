# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.2] - 2026-12-16

### Fixed
- The migration failed on MySQL: the generated polymorphic index name was 74 characters, over MySQL's 64-character limit. The index now has an explicit name, `one_time_passwords_passwordable_index`.

## [1.1.1] - 2026-12-16

### Fixed
- Generating an OTP now expires the model's previous active OTPs. `expireAllFor()` only matched rows with no expiry, but every OTP is created with one, so it never expired anything.

## [1.1.0] - 2026-12-15

### Added
- Laravel 13 support (`illuminate/*` `^12.0 || ^13.0`, Testbench `^10.0 || ^11.0`)
- CI matrix covering Laravel 12 and 13 on PHP 8.3 and 8.4
- CI `composer audit` step that fails the build on dependency security advisories

### Changed
- Minimum PHP version raised to 8.3

## [1.0.0] - 2025-11-29

### Added
- Initial release
- OneTimePassword model with polymorphic relationships
- OneTimePasswordable trait for any Eloquent model
- OtpService for OTP generation, verification, and management
- OtpGenerator with configurable alphabet, length, and hashing
- OtpValidator for validation logic
- Configurable OTP expiration times
- One-time use enforcement
- Secure password hashing (bcrypt/argon2)
- Events: OneTimePasswordCreated, OneTimePasswordUsed
- Complete test coverage (17 tests, 24 assertions)
- Migrations and factories
- Laravel service provider with auto-discovery

[Unreleased]: https://github.com/blamodex/laravel-otp/compare/v1.1.2...HEAD
[1.1.2]: https://github.com/blamodex/laravel-otp/compare/v1.1.1...v1.1.2
[1.1.1]: https://github.com/blamodex/laravel-otp/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/blamodex/laravel-otp/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/blamodex/laravel-otp/releases/tag/v1.0.0
