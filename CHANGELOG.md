# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.0] - 10 December 2026
### Added
- Czech (cs_CZ) translations

### Fixed
- Czech postcodes always failed validation: the placeholder and mask now use the Czech format 123 45 instead of the Austrian 1234
- Postcode label is now consistent for shipping and billing, and "Region" is used instead of "State" for the Czech regions (kraje)

## [1.0.0] - 27 November 2026
### Added
- First release: a Loki Checkout add-on for the Czech Republic (CZ)
- Czech-specific labels for street, house number, addition, postcode and state in the billing and shipping address forms, with a postcode mask and placeholder
- A Czech address grid layout where the country field spans the full width

### Fixed
- Country-specific settings now actually apply to Czech addresses, because they use the new address-specific and country-specific layout handles

