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
 * Block class for block_prerequisitemap.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Prerequisite Map block.
 *
 * Renders the learner's pathway across all courses gated by the
 * availability_prerequisite condition, with completion-aware status
 * indicators (completed / in progress / available / locked).
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_prerequisitemap extends block_base {
    /**
     * Initialise the block.
     *
     * @return void
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_prerequisitemap');
    }

    /**
     * Define where this block can be placed.
     *
     * @return array
     */
    public function applicable_formats() {
        return [
            'all'         => false,
            'my'          => true,
            'site'        => true,
            'course-view' => true,
        ];
    }

    /**
     * This block has no global configuration.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * Only one instance of this block is allowed per page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Build the block content.
     *
     * @return stdClass|null The block content object, or null when empty.
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text   = '';
        $this->content->footer = '';

        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }

        // Detect the current course context, falling back through several methods.
        $currentcourseid = null;

        // Method 1: the page course property.
        if (!empty($this->page->course) && $this->page->course->id != SITEID) {
            $currentcourseid = (int)$this->page->course->id;
        }

        // Method 2: the page context, when it is a course context.
        if (!$currentcourseid && $this->page->context) {
            if ($this->page->context->contextlevel == CONTEXT_COURSE) {
                $currentcourseid = (int)$this->page->context->instanceid;
            }
        }

        // Method 3: the "id" URL parameter.
        if (!$currentcourseid) {
            $courseparam = optional_param('id', null, PARAM_INT);
            if ($courseparam && $courseparam != SITEID) {
                $currentcourseid = $courseparam;
            }
        }

        $view = new \block_prerequisitemap\output\pathway_view($USER->id, $currentcourseid);
        $renderer = $this->page->get_renderer('block_prerequisitemap');
        $this->content->text = $renderer->render($view);

        return $this->content;
    }
}
