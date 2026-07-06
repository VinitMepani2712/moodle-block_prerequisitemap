# Prerequisite Map block (block_prerequisitemap)

A Moodle block plugin that displays a student-facing learning pathway, showing completed, in-progress, available, and locked courses based on prerequisite relationships defined by the [availability_prerequisite](https://moodle.org/plugins/availability_prerequisite) condition.

## Features

- Auto-discovers pathway courses by scanning availability conditions — no separate configuration required.
- Groups courses into stages using topological ordering of prerequisites.
- Four per-course states: **Completed**, **In progress**, **Available**, **Locked**.
- Compact summary bar showing overall pathway progress.
- Works on the Dashboard (`/my`), site home, and course pages.

## Requirements

- Moodle 4.1 or later (tested up to Moodle 5.2)
- The `availability_prerequisite` plugin must be installed and active.

## Installation

1. Copy the `prerequisitemap` folder into your Moodle's `blocks/` directory so the final path is `blocks/prerequisitemap`.
2. Visit **Site administration → Notifications** as an administrator to complete the install.
3. As a student (or while logged in as the test user), turn on editing on the Dashboard and add the **Prerequisite Map** block.

Alternative install: zip the `prerequisitemap` folder and upload it via **Site administration → Plugins → Install plugins**.

## Usage

The block requires no per-instance configuration. As soon as one or more
courses on the site use the **Course prerequisite** availability condition,
those courses (and their referenced prerequisites) appear in the block,
grouped into stages, with status icons updated against the viewing user's
course completion record.

States:

| State        | Meaning                                                                |
|--------------|------------------------------------------------------------------------|
| Completed    | The user has a `course_completions` entry with `timecompleted` set.    |
| In progress  | All prerequisites are met and the user is currently enrolled.          |
| Available    | All prerequisites are met but the user is not yet enrolled.            |
| Locked       | One or more prerequisites have not been completed.                     |

---

## Compatibility

| Moodle | PHP  | Status       |
| ------ | ---- | ------------ |
| 4.1    | 7.4+ | ✅ Supported |
| 4.2    | 8.0+ | ✅ Supported |
| 4.3    | 8.0+ | ✅ Supported |
| 4.4    | 8.1+ | ✅ Supported |
| 4.5    | 8.1+ | ✅ Supported |
| 5.0    | 8.2+ | ✅ Supported |

---

## Privacy

This plugin does not store any personal data. It reads existing course
completion and enrolment data already held by Moodle.

## Contributing

Pull requests are welcome. Please ensure:

- Code follows [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle)
- PHPUnit tests pass
- Behat scenarios pass

## License

GNU General Public License v3 or later.
See [LICENSE](https://www.gnu.org/licenses/gpl-3.0.html) for details.


## Author

Developed by [Vinit Mepani](https://github.com/VinitMepani2712).
