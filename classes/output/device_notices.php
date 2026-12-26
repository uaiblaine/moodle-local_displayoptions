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

use local_displayoptions\local\device;
use local_displayoptions\local\login;

/**
 * What the script of a page needs to know about this device, and the notices it may show there.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class device_notices implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param array $data What {@see device::for_script()} returned, and 'startsover': whether the page has a question of its
     *     own, so that this one and the news of a copy wait for a later page; 'asked': null unless the page shows the
     *     question about how the pages should look.
     * @param bool $canask Whether this page may show a notice at all.
     */
    public function __construct(
        /** @var array What the script needs to know. */
        private readonly array $data,
        /** @var bool Whether this page may show a notice at all. */
        private readonly bool $canask,
    ) {
    }

    /**
     * The template's context.
     *
     * @param \renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $isvisitor = !$this->data['account'];
        $notices = [];
        if ($this->canask) {
            if (!$this->data['startsover'] && ($isvisitor || device::can_keep())) {
                $notices[] = [
                    'name' => 'question',
                    'title' => get_string('keepquestion', 'local_displayoptions'),
                    'message' => $isvisitor
                        ? get_string('keepquestionvisitor', 'local_displayoptions', device::DAYS)
                        : get_string('keepquestionaccount', 'local_displayoptions', device::DAYS),
                    'buttons' => [
                        ['action' => 'keep', 'label' => get_string('keep', 'local_displayoptions')],
                        ['action' => 'now', 'label' => get_string('onlynow', 'local_displayoptions')],
                    ],
                ];
                $notices[] = [
                    'name' => 'keep',
                    'message' => get_string('answeredkeep', 'local_displayoptions', device::DAYS),
                ];
                $notices[] = [
                    'name' => 'now',
                    'message' => $isvisitor
                        ? get_string('answerednowvisitor', 'local_displayoptions')
                        : get_string('answerednowaccount', 'local_displayoptions'),
                ];
            }
            if ($this->data['asked']) {
                $notices[] = [
                    'name' => 'asked',
                    'title' => get_string('questionheading', 'local_displayoptions'),
                    'message' => get_string('questionnotice', 'local_displayoptions'),
                    'opens' => [
                        'panel' => $this->data['panel'],
                        'label' => get_string('seeoptions', 'local_displayoptions'),
                    ],
                    'buttons' => [
                        ['action' => 'dismiss', 'label' => get_string('dismiss', 'local_displayoptions')],
                    ],
                ];
            }
            if (!$isvisitor) {
                $notices[] = [
                    'name' => 'hidden',
                    'message' => get_string('tabhidden', 'local_displayoptions'),
                    'link' => [
                        'url' => (new \moodle_url('/local/displayoptions/preferences.php'))->out(false),
                        'label' => get_string('tabhiddenlink', 'local_displayoptions'),
                    ],
                    'buttons' => [
                        ['action' => 'show', 'label' => get_string('undo', 'local_displayoptions')],
                    ],
                ];
            }
            if (!$isvisitor && !$this->data['startsover'] && login::take_notice()) {
                $notices[] = [
                    'name' => 'copied',
                    'message' => get_string('copiedatlogin', 'local_displayoptions'),
                    'buttons' => [
                        ['action' => 'undo', 'label' => get_string('undo', 'local_displayoptions')],
                    ],
                ];
            }
        }
        return [
            'data' => json_encode($this->data),
            'notices' => array_map(
                // A question has its two answers and no third way out.
                fn($notice) => $notice + [
                    'title' => '',
                    'link' => null,
                    'opens' => null,
                    'hasbuttons' => isset($notice['buttons']),
                    'buttons' => [],
                    'isclosable' => !in_array($notice['name'], ['question', 'asked'], true),
                ],
                $notices
            ),
        ];
    }
}
