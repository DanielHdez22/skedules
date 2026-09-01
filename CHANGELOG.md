# Changelog

All notable changes to Skedules will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Pure-logic architecture: the library computes, validates, prices, and structures data without touching the database. The host app persists with its own models.
- `Skedules` facade and fluent builder with `availability`, `booking`, `hold`, `blocked`, `overtime`, `pricing`, `rules`, `modify`, and `cancel` actions.
- Enums: `Type`, `DurationMode`, `Status`, `Recurrence`, `ModifierType`, `RuleType`, `HoldStatus`.
- Data objects: `Request`, `BookingProposal`, `HoldProposal`, `CancellationProposal`, `Reschedule`, `TimeSlot`, `Conflict`.
- Services: `AvailabilityService`, `ValidationService`, `PricingService`, `RecurrenceService`.
- Recurrence expansion through the builder: `->to()` sets the window and the proposal carries every concrete slot in `occurrences`.
- Status-aware proposals: `BookingProposal` ships `Status::PENDING`; `HoldProposal` ships `HoldStatus::ACTIVE` and exposes `isExpired()`.
- Config wiring: `default_duration`, `buffer`, `timezone`, `allow_overlaps`, `advance_booking_days`, and `cancellation_hours` drive builder defaults when no explicit value is given.
- Optional `Bookable` trait with sensible defaults for host models.
- Example files, PHPUnit suite, and CI workflow.

### Changed

- `blocked()` and `overtime()` emit `RuleType::BLOCKED_PERIOD` and `RuleType::OVERTIME` type values.
- `modify()` excludes the source booking from availability and conflict checks, and tags the proposal with a `Reschedule` in `metadata['reschedule']`.

### Removed

- Unused data objects: `Cancellation`, `Result`, `SlotFilter`.