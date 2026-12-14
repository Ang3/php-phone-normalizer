# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). Until 1.0, minor versions may contain breaking changes.

## [0.2.0] - Unreleased

### Changed

- The accepted types are a list of `PhoneType` enums (`PhoneType::Mobile`...), which replaces `PhoneNormalizer::TYPES`.
- Compatible with `ang3/php-normalizer` 0.2.
- The documentation presents the normalizer as a standalone library, without reference to any consumer.

## [0.1.0] - 2026-12-14

First release: `PhoneNormalizer` on libphonenumber, with candidate regions, several numbers per value, typographic
punctuation, accepted types and formats.

[0.2.0]: https://github.com/Ang3/php-phone-normalizer/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/Ang3/php-phone-normalizer/releases/tag/v0.1.0
