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

namespace block_prerequisitemap;

use block_prerequisitemap\privacy\provider;

/**
 * Unit tests for the block_prerequisitemap privacy provider.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_prerequisitemap\privacy\provider
 */
final class privacy_provider_test extends \advanced_testcase {
    /**
     * The provider is a null provider and returns a valid reason string.
     *
     * @return void
     */
    public function test_get_reason(): void {
        $this->resetAfterTest(true);

        $reason = provider::get_reason();
        $this->assertSame('privacy:metadata', $reason);

        // The referenced language string must exist and be a non-empty string.
        $text = get_string($reason, 'block_prerequisitemap');
        $this->assertIsString($text);
        $this->assertNotEmpty($text);
    }
}
