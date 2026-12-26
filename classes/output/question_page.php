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

namespace local_displayoptions\output;

use local_displayoptions\local\engine;

/**
 * The question about how the pages should look: the boxes and the two ways on.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class question_page implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param array $boxes The boxes, from {@see \local_displayoptions\local\question::open()}.
     * @param array $notices What the registration still has to say, from {@see \core\notification::fetch()}.
     * @param \moodle_url $url The page's own address, where the form is sent.
     */
    public function __construct(
        /** @var array The boxes. */
        private readonly array $boxes,
        /** @var array What the registration still has to say. */
        private readonly array $notices,
        /** @var \moodle_url The page's own address. */
        private readonly \moodle_url $url,
    ) {
    }

    /**
     * The template's context.
     *
     * @param \renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $boxes = [];
        foreach ($this->boxes as $name => $box) {
            [$label, $detail] = $this->words($name);
            $boxes[] = $box + ['name' => $name, 'label' => $label, 'detail' => $detail, 'is' . $name => true];
        }
        return [
            'notices' => array_map(fn($notice) => [
                'html' => $output->render_from_template($notice->get_template_name(), $notice->export_for_template($output)),
            ], $this->notices),
            'action' => $this->url->out(false),
            'sesskey' => sesskey(),
            'boxes' => $boxes,
            'panelid' => engine::PANEL_ID,
        ];
    }

    /**
     * What a box says: about the page, and never about the person.
     *
     * @param string $name The box's name.
     * @return array Its name and what it does, in words.
     */
    private function words(string $name): array {
        return match ($name) {
            'largertext' => [
                get_string('boxlargertext', 'local_displayoptions'),
                get_string('boxlargertextinfo', 'local_displayoptions'),
            ],
            'highcontrast' => [
                get_string('boxhighcontrast', 'local_displayoptions'),
                get_string('boxhighcontrastinfo', 'local_displayoptions'),
            ],
            'clearerletters' => [
                get_string('boxclearerletters', 'local_displayoptions'),
                get_string('boxclearerlettersinfo', 'local_displayoptions'),
            ],
            'lessmovement' => [
                get_string('boxlessmovement', 'local_displayoptions'),
                get_string('boxlessmovementinfo', 'local_displayoptions'),
            ],
        };
    }
}
