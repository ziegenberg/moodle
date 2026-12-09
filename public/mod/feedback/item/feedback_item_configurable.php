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
 * Interface for feedback item types that require additional site configuration.
 *
 * Item types that implement this interface are hidden from the "Add question" menu
 * and skipped when building the student's pages when they report not being
 * configured.
 *
 * @package   mod_feedback
 * @copyright 2026 Daniel Ziegenberg <daniel@ziegenberg.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface feedback_item_configurable {
    /**
     * Check whether the feedback item can be used based on the current site configuration.
     *
     * @return bool true if the item is configured and can be used
     */
    public static function is_configured(): bool;
}
