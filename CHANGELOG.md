# Changelog

All notable changes to Skedules will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Pure-logic architecture: the library computes, validates, prices, and structures data without touching the database. The host app persists with its own models.
- `Skedules` facade and fluent builder with `availability`, `booking`, `hold`, `blocked`, `overtime`, `pricing`, `rules`, `modify`, and `cancel` actions.
- Enums: `Type`, `DurationMode`, `Status`, `Recurrence`, `ModifierType`, `RuleType`, `HoldStatus`.
- Data objects: `Request`, `BookingProposal`, `HoldProposal`, `CancellationProposal`, `TimeSlot`, `Conflict`, `SlotFilter`, `Cancellation`, `Reschedule`.
- Services: `AvailabilityService`, `ValidationService`, `PricingService`, `RecurrenceService`.
- Optional `Bookable` trait with sensible defaults for host models.
- Example files, PHPUnit suite, and CI workflow.