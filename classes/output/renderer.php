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
 * Renderer for block_prerequisitemap.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_prerequisitemap\output;

use plugin_renderer_base;

/**
 * Block renderer.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends plugin_renderer_base {
    /**
     * Render the pathway view.
     *
     * Called automatically by $output->render($pathwayview).
     *
     * @param pathway_view $view The pathway renderable.
     * @return string The rendered HTML.
     */
    public function render_pathway_view(pathway_view $view) {
        return $this->render_from_template(
            'block_prerequisitemap/main',
            $view->export_for_template($this)
        );
    }
}
