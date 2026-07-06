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
 * Pathway view renderable for block_prerequisitemap.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_prerequisitemap\output;

use renderable;
use templatable;
use renderer_base;
use stdClass;
use moodle_url;
use context_course;

/**
 * Builds the learner pathway data structure for the block template.
 *
 * The class scans all visible courses restricted by the
 * availability_prerequisite condition, arranges them into stages using a
 * topological ordering of their prerequisite relationships, and annotates
 * each course with a completion-aware state for the viewing user.
 *
 * @package    block_prerequisitemap
 * @copyright  2026 Vinit Mepani
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pathway_view implements renderable, templatable {
    /** @var int Maximum number of prerequisite-gated courses to scan. */
    const MAX_COURSES = 250;

    /** @var string State: course completed by the user. */
    const STATE_COMPLETED = 'completed';

    /** @var string State: prerequisites met and the user is enrolled. */
    const STATE_INPROGRESS = 'inprogress';

    /** @var string State: prerequisites met but the user is not yet enrolled. */
    const STATE_AVAILABLE = 'available';

    /** @var string State: one or more prerequisites are outstanding. */
    const STATE_LOCKED = 'locked';

    /** @var int The id of the user the pathway is rendered for. */
    protected $userid;

    /** @var int|null Optional course id to focus the pathway on. */
    protected $courseid;

    /** @var array Request-level cache of exported data, keyed by "userid:courseid". */
    protected static $cache = [];

    /**
     * Constructor.
     *
     * @param int $userid The id of the user viewing the pathway.
     * @param int|null $courseid Optional course id to focus the pathway chain on.
     */
    public function __construct($userid, $courseid = null) {
        $this->userid = (int)$userid;
        $this->courseid = $courseid ? (int)$courseid : null;
    }

    /**
     * Export the pathway data for rendering with the Mustache template.
     *
     * @param renderer_base $output The renderer requesting the data.
     * @return stdClass The template context.
     */
    public function export_for_template(renderer_base $output) {
        global $DB;

        $cachekey = $this->userid . ':' . ($this->courseid ?? 'all');
        if (isset(self::$cache[$cachekey])) {
            return self::$cache[$cachekey];
        }

        $coursesdata = $this->get_all_courses_with_prerequisites($DB);

        if (empty($coursesdata['courses'])) {
            return $this->empty_context($cachekey);
        }

        $courses = $coursesdata['courses'];
        $graph = $coursesdata['graph'];

        if ($this->courseid && isset($courses[$this->courseid])) {
            $courses = $this->get_course_chain($this->courseid, $courses, $graph);
        }

        if (empty($courses)) {
            return $this->empty_context($cachekey);
        }

        $nodes = [];
        $edges = [];
        foreach ($courses as $cid => $c) {
            foreach ($c->prereqs as $pid) {
                if (isset($courses[$pid])) {
                    $edges[] = ['from' => $pid, 'to' => $cid];
                }
            }

            $activitylist = $this->get_course_activities($cid);
            $activitytotal = count($activitylist);
            $activitycompleted = count(array_filter($activitylist, function ($a) {
                return $a->completed;
            }));

            $requiredactivities = array_filter($activitylist, function ($a) {
                return $a->required;
            });
            $activityrequired = count($requiredactivities);
            $activityrequiredcompleted = count(array_filter($requiredactivities, function ($a) {
                return $a->completed;
            }));

            if ($activityrequired > 0) {
                $activitypercent = (int)round(($activityrequiredcompleted / $activityrequired) * 100);
            } else {
                $activitypercent = $activitytotal > 0
                    ? (int)round(($activitycompleted / $activitytotal) * 100) : 0;
            }

            $nodes[$cid] = (object)[
                'id' => $cid,
                'fullname' => format_string($c->fullname),
                'shortname' => format_string($c->shortname),
                'url' => (new moodle_url('/course/view.php', ['id' => $cid]))->out(false),
                'prereqs' => $c->prereqs,
                'state' => self::STATE_LOCKED,
                'activities' => $activitylist,
                'activitytotal' => $activitytotal,
                'activitycompleted' => $activitycompleted,
                'activitypercent' => $activitypercent,
                'activityrequired' => $activityrequired,
                'activityrequiredcompleted' => $activityrequiredcompleted,
                'hasactivities' => $activitytotal > 0,
                'hasrequired' => $activityrequired > 0,
            ];
        }

        $completed = $this->get_completed_courses(array_keys($nodes));
        foreach ($nodes as $cid => $node) {
            if (in_array($cid, $completed)) {
                $node->state = self::STATE_COMPLETED;
            } else if ($this->all_prereqs_met($node->prereqs, $completed)) {
                $ctx = context_course::instance($cid, IGNORE_MISSING);
                $node->state = ($ctx && is_enrolled($ctx, $this->userid))
                    ? self::STATE_INPROGRESS : self::STATE_AVAILABLE;
            }
            $node->islocked = ($node->state === self::STATE_LOCKED);
        }

        $levels = $this->compute_levels(array_keys($nodes), $edges);

        $icons = [
            self::STATE_COMPLETED => 'fa fa-check-circle',
            self::STATE_INPROGRESS => 'fa fa-spinner',
            self::STATE_AVAILABLE => 'fa fa-circle-o',
            self::STATE_LOCKED => 'fa fa-lock',
        ];
        $labels = [
            self::STATE_COMPLETED => get_string('statecompleted', 'block_prerequisitemap'),
            self::STATE_INPROGRESS => get_string('stateinprogress', 'block_prerequisitemap'),
            self::STATE_AVAILABLE => get_string('stateavailable', 'block_prerequisitemap'),
            self::STATE_LOCKED => get_string('statelocked', 'block_prerequisitemap'),
        ];

        $grouped = [];
        foreach ($nodes as $cid => $node) {
            $node->stateicon = $icons[$node->state];
            $node->statelabel = $labels[$node->state];
            $node->iscompleted = ($node->state === self::STATE_COMPLETED);
            $node->level = $levels[$cid] ?? 0;

            // Precompute per-activity display flags so the template needs no
            // deep parent-context lookups (which Mustache does not handle well).
            foreach ($node->activities as $activity) {
                $activity->islocked = $node->islocked;
                $activity->showlink = !$node->islocked;
            }

            $grouped[$node->level][] = $node;
        }
        ksort($grouped);

        $stages = [];
        foreach ($grouped as $level => $items) {
            $stages[] = (object)[
                'label' => get_string('stage', 'block_prerequisitemap', $level + 1),
                'nodes' => $items,
            ];
        }

        $total = count($nodes);
        $done = count(array_filter($nodes, function ($n) {
            return $n->state === self::STATE_COMPLETED;
        }));

        $data = (object)[
            'stages' => $stages,
            'hasstages' => !empty($stages),
            'total' => $total,
            'done' => $done,
            'percent' => $total ? (int)round(($done / $total) * 100) : 0,
            'empty' => false,
        ];

        self::$cache[$cachekey] = $data;
        return $data;
    }

    /**
     * Build and cache the "empty pathway" template context.
     *
     * @param string $cachekey The cache key to store the context under.
     * @return stdClass The empty template context.
     */
    protected function empty_context($cachekey) {
        $data = (object)[
            'stages' => [],
            'hasstages' => false,
            'total' => 0,
            'done' => 0,
            'percent' => 0,
            'empty' => true,
        ];
        self::$cache[$cachekey] = $data;
        return $data;
    }

    /**
     * Load all visible courses that declare prerequisite availability conditions.
     *
     * @param \moodle_database $db The database instance.
     * @return array An array with 'courses' (keyed by id) and 'graph' (id => prereq ids).
     */
    protected function get_all_courses_with_prerequisites($db) {
        try {
            $sql = "SELECT DISTINCT c.id, c.fullname, c.shortname
                      FROM {course} c
                      JOIN {course_modules} cm ON cm.course = c.id
                     WHERE c.visible = 1 AND c.id <> :siteid AND cm.availability IS NOT NULL";
            $candidates = $db->get_records_sql($sql, ['siteid' => SITEID], 0, self::MAX_COURSES);

            if (empty($candidates)) {
                return ['courses' => [], 'graph' => []];
            }

            $courses = [];
            $graph = [];

            foreach ($candidates as $cid => $c) {
                $cms = $db->get_records('course_modules', ['course' => $cid], '', 'id, availability');
                $prereqs = [];
                foreach ($cms as $cm) {
                    if (!empty($cm->availability)) {
                        $prereqs = array_merge($prereqs, $this->extract_prereq_ids($cm->availability));
                    }
                }

                if (!empty($prereqs)) {
                    $c->prereqs = array_values(array_unique($prereqs));
                    $courses[$cid] = $c;
                    $graph[$cid] = $c->prereqs;
                }
            }

            if (empty($courses)) {
                return ['courses' => [], 'graph' => []];
            }

            $allprereqids = array_unique(array_merge(...array_values($graph)));
            foreach ($allprereqids as $pid) {
                if (!isset($courses[$pid])) {
                    $c = $db->get_record('course', ['id' => $pid, 'visible' => 1], 'id, fullname, shortname');
                    if ($c) {
                        $c->prereqs = [];
                        $courses[$pid] = $c;
                        $graph[$pid] = [];
                    }
                }
            }

            return ['courses' => $courses, 'graph' => $graph];
        } catch (\Exception $e) {
            return ['courses' => [], 'graph' => []];
        }
    }

    /**
     * Build the prerequisite chain (ancestors and descendants) for a focus course.
     *
     * @param int $courseid The focus course id.
     * @param array $courses All discovered courses keyed by id.
     * @param array $graph The prerequisite graph (id => prereq ids).
     * @return array The subset of courses that form the chain, keyed by id.
     */
    protected function get_course_chain($courseid, $courses, $graph) {
        $chain = [];
        $visited = [];

        $this->trace_backwards($courseid, $courses, $graph, $chain, $visited);
        $this->trace_forwards($courseid, $courses, $graph, $chain, $visited);

        return $chain;
    }

    /**
     * Walk backwards through prerequisites, collecting ancestor courses.
     *
     * @param int $courseid The current course id.
     * @param array $courses All discovered courses keyed by id.
     * @param array $graph The prerequisite graph.
     * @param array $chain The accumulating chain (passed by reference).
     * @param array $visited The set of visited ids (passed by reference).
     * @return void
     */
    protected function trace_backwards($courseid, $courses, $graph, &$chain, &$visited) {
        if (isset($visited[$courseid])) {
            return;
        }
        $visited[$courseid] = true;

        if (isset($courses[$courseid])) {
            $chain[$courseid] = $courses[$courseid];
        }

        if (!empty($graph[$courseid])) {
            foreach ($graph[$courseid] as $prereqid) {
                $this->trace_backwards($prereqid, $courses, $graph, $chain, $visited);
            }
        }
    }

    /**
     * Walk forwards through dependents, collecting descendant courses.
     *
     * @param int $courseid The current course id.
     * @param array $courses All discovered courses keyed by id.
     * @param array $graph The prerequisite graph.
     * @param array $chain The accumulating chain (passed by reference).
     * @param array $visited The set of visited ids (passed by reference).
     * @return void
     */
    protected function trace_forwards($courseid, $courses, $graph, &$chain, &$visited) {
        foreach ($graph as $cid => $prereqs) {
            if (in_array($courseid, $prereqs) && !isset($visited[$cid])) {
                $visited[$cid] = true;
                if (isset($courses[$cid])) {
                    $chain[$cid] = $courses[$cid];
                }
                $this->trace_forwards($cid, $courses, $graph, $chain, $visited);
            }
        }
    }

    /**
     * Extract prerequisite course ids from an availability JSON tree.
     *
     * @param string $availability The raw availability JSON.
     * @return int[] The referenced prerequisite course ids.
     */
    protected function extract_prereq_ids($availability) {
        $tree = json_decode($availability, true);
        if (!$tree) {
            return [];
        }

        $ids = [];
        $this->walk_json($tree, $ids);
        return $ids;
    }

    /**
     * Recursively walk an availability tree collecting prerequisite course ids.
     *
     * @param mixed $node The current node (array or object).
     * @param int[] $ids The accumulating id list (passed by reference).
     * @return void
     */
    protected function walk_json($node, &$ids) {
        if (is_array($node)) {
            if (isset($node['type']) && $node['type'] === 'prerequisite' && !empty($node['course'])) {
                $ids[] = (int)$node['course'];
                return;
            }
            foreach ($node as $item) {
                $this->walk_json($item, $ids);
            }
        } else if (is_object($node)) {
            if (isset($node->type) && $node->type === 'prerequisite' && !empty($node->course)) {
                $ids[] = (int)$node->course;
                return;
            }
            if (!empty($node->c) && is_array($node->c)) {
                foreach ($node->c as $child) {
                    $this->walk_json($child, $ids);
                }
            }
        }
    }

    /**
     * Get the ids of courses the user has completed, from a candidate set.
     *
     * @param int[] $courseids The candidate course ids.
     * @return int[] The completed course ids.
     */
    protected function get_completed_courses($courseids) {
        global $DB;
        if (empty($courseids)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $params['userid'] = $this->userid;
        return array_map('intval', $DB->get_fieldset_sql(
            "SELECT course
               FROM {course_completions}
              WHERE userid = :userid AND course $insql AND timecompleted IS NOT NULL",
            $params
        ));
    }

    /**
     * Determine whether all of a course's prerequisites have been completed.
     *
     * @param int[] $prereqs The prerequisite course ids.
     * @param int[] $completed The completed course ids.
     * @return bool True when every prerequisite is completed.
     */
    protected function all_prereqs_met($prereqs, $completed) {
        foreach ($prereqs as $pid) {
            if (!in_array($pid, $completed)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Assign a depth level to each course based on its prerequisite chain.
     *
     * @param int[] $courseids The course ids to level.
     * @param array $edges The prerequisite edges (each ['from' => id, 'to' => id]).
     * @return array A map of course id => level.
     */
    protected function compute_levels($courseids, $edges) {
        $incoming = array_fill_keys($courseids, []);
        foreach ($edges as $e) {
            $incoming[$e['to']][] = $e['from'];
        }

        $levels = [];
        $assign = function ($cid, $stack = []) use (&$assign, &$levels, $incoming) {
            if (isset($levels[$cid])) {
                return $levels[$cid];
            }
            if (in_array($cid, $stack)) {
                return 0;
            }
            if (empty($incoming[$cid])) {
                return $levels[$cid] = 0;
            }

            $stack[] = $cid;
            $max = 0;
            foreach ($incoming[$cid] as $pid) {
                $max = max($max, $assign($pid, $stack) + 1);
            }
            return $levels[$cid] = $max;
        };

        foreach ($courseids as $cid) {
            $assign($cid);
        }
        return $levels;
    }

    /**
     * Get the visible activities of a course with the user's completion status.
     *
     * @param int $courseid The course id.
     * @return array A list of activity objects for the template.
     */
    protected function get_course_activities($courseid) {
        global $DB;

        try {
            $modinfo = get_fast_modinfo($courseid);
            $activities = [];

            $allcompletions = $DB->get_records(
                'course_modules_completion',
                ['userid' => $this->userid],
                '',
                'coursemoduleid, completionstate, timemodified'
            );

            foreach ($modinfo->get_cms() as $cm) {
                if (!$cm->visible || $cm->is_stealth()) {
                    continue;
                }

                $completion = $allcompletions[$cm->id] ?? null;
                $iscompleted = $completion && $completion->completionstate >= 1;
                $isrequired = ($cm->completion != COMPLETION_TRACKING_NONE);

                $activities[] = (object)[
                    'id' => $cm->id,
                    'name' => format_string($cm->get_name()),
                    'modname' => $cm->modname,
                    'url' => $cm->url ? $cm->url->out(false) : '',
                    'completed' => $iscompleted,
                    'required' => $isrequired,
                ];
            }

            return $activities;
        } catch (\Exception $e) {
            return [];
        }
    }
}
