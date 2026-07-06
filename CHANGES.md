
# Changelog

## 1.0.0 - 2026-07-06

### Added

* Initial release of block_prerequisitemap.
* Student-facing learning pathway that auto-discovers courses gated by the
  `availability_prerequisite` condition — no per-instance configuration needed.
* Topological staging of courses based on their prerequisite relationships.
* Four completion-aware course states: Completed, In progress, Available and
  Locked, evaluated against the viewing user's course completion and
  enrolment records.
* Per-course activity list with completion status and a required-activity
  progress summary, shown through a native `<details>`/`<summary>` disclosure
  widget (no JavaScript required).
* Overall pathway progress bar.
* Works on the Dashboard (`/my`), the site home and course pages.
* GDPR privacy provider — the block stores no personal data of its own.
* Compatible with Moodle 4.1 through 5.2.
