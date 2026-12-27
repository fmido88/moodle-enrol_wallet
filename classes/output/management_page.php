<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * The common setup of the management pages and the reports.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\output;

use core\context\system;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\urls\reports;
use renderable;
use renderer_base;
use templatable;

/**
 * The title, the breadcrumbs, what the page is for and the buttons of the related pages.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class management_page implements renderable, templatable {
    /**
     * Use setup().
     * @param manage|reports $page the page whose place in the menu is shown.
     */
    protected function __construct(
        /** @var manage|reports the page whose place in the menu is shown. */
        protected manage|reports $page
    ) {
    }

    /**
     * Set up the page. It checks no capability.
     *
     * @param  manage|reports $page
     * @param  string         $title
     * @param  array          $params the parameters of the url.
     * @param  ?reports       $parent for a page that is opened from a report and isn't in the menu.
     * @return self
     */
    public static function setup(manage|reports $page, string $title, array $params = [], ?reports $parent = null): self {
        global $PAGE;

        $url = $page->url($params);
        $PAGE->set_context(system::instance());
        $PAGE->set_pagelayout('admin');
        $PAGE->set_url($url);
        $PAGE->set_title($title);
        $PAGE->set_heading($title);

        // The administration tree is there for administrators only, so its place in it isn't used.
        $PAGE->navbar->ignore_active();

        if (!dashboard::can_access()) {
            $PAGE->navbar->add(get_string('mywallet', 'enrol_wallet'), pages::WALLET->url());
        } else if ($page !== manage::DASHBOARD) {
            $PAGE->navbar->add(get_string('dashboard', 'enrol_wallet'), manage::DASHBOARD->url());
        }

        if ($parent) {
            $PAGE->navbar->add(dashboard::get_tool_name($parent), $parent->url());
        }

        $PAGE->navbar->add($title, $url);

        return new self($parent ?? $page);
    }

    /**
     * The header of the page with what it is for and the related pages.
     * @return string
     */
    public function header(): string {
        global $OUTPUT;

        // Not before the header: the block regions and the scripts belong to the renderer of the theme.
        return $OUTPUT->header()
            . $OUTPUT->render_from_template('enrol_wallet/management_header', $this->export_for_template($OUTPUT));
    }

    #[\Override()]
    public function export_for_template(renderer_base $output): array {
        $current = $this->page->out();
        $data = ['tools' => [], 'intro' => '', 'hastools' => false];

        foreach (dashboard::get_groups() as $group) {
            if (!\in_array($current, array_column($group['links'], 'url'), true)) {
                continue;
            }

            foreach ($group['links'] as $link) {
                $link['current'] = $link['url'] === $current;

                if ($link['current']) {
                    $data['intro'] = get_string($link['key'] . '_help', 'enrol_wallet');
                    // The form is on this page.
                    $link['form'] = null;
                }

                $data['tools'][] = $link;
            }
        }

        $data['hastools'] = \count($data['tools']) > 1;

        return $data;
    }
}
