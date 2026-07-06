<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Privacy provider for block_prerequisitemap.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_prerequisitemap\privacy;

use core_privacy\local\metadata\null_provider;

/**
 * Privacy provider.
 *
 * This block stores no personal data of its own; it only displays course
 * completion and enrolment information already held by Moodle.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements null_provider {
    /**
     * Returns the language string that explains why no data is stored.
     *
     * @return string The lang string identifier.
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
