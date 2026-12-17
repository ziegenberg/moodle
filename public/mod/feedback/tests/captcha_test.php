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

namespace mod_feedback;

use advanced_testcase;
use feedback_item_captcha;
use mod_feedback_complete_form;
use mod_feedback_completion;
use mod_feedback_structure;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/feedback/lib.php');
require_once($CFG->dirroot . '/mod/feedback/item/captcha/lib.php');

/**
 * Tests for the captcha feedback item.
 *
 * @package   mod_feedback
 * @copyright 2026 Daniel Ziegenberg <daniel@ziegenberg.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(feedback_item_captcha::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(mod_feedback_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(mod_feedback_structure::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('feedback_load_feedback_items_options')]
#[\PHPUnit\Framework\Attributes\CoversFunction('feedback_load_feedback_items')]
#[\PHPUnit\Framework\Attributes\CoversFunction('feedback_item_is_configured')]
final class captcha_test extends advanced_testcase {
    /**
     * Test that the captcha item is only considered configured when both reCAPTCHA keys are set.
     */
    public function test_is_configured(): void {
        $this->resetAfterTest();

        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');
        $this->assertFalse(feedback_item_captcha::is_configured());

        set_config('recaptchapublickey', 'publickey');
        $this->assertFalse(feedback_item_captcha::is_configured());

        set_config('recaptchaprivatekey', 'privatekey');
        $this->assertTrue(feedback_item_captcha::is_configured());

        set_config('recaptchapublickey', '');
        $this->assertFalse(feedback_item_captcha::is_configured());
    }

    /**
     * Test that the captcha item is only offered in the add question menu when reCAPTCHA is configured.
     */
    public function test_item_offered_only_when_configured(): void {
        $this->resetAfterTest();

        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');
        $this->assertArrayNotHasKey('captcha', feedback_load_feedback_items_options());

        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $this->assertArrayHasKey('captcha', feedback_load_feedback_items_options());
    }

    /**
     * Test that feedback_load_feedback_items() returns all item types even when reCAPTCHA is
     * not configured, while the add question menu filters the captcha item out.
     */
    public function test_load_feedback_items_returns_all_types(): void {
        $this->resetAfterTest();

        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');
        $this->assertContains('captcha', feedback_load_feedback_items());
        $this->assertArrayNotHasKey('captcha', feedback_load_feedback_items_options());

        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $this->assertContains('captcha', feedback_load_feedback_items());
        $this->assertArrayHasKey('captcha', feedback_load_feedback_items_options());
    }

    /**
     * Test that the stored hasvalue of a captcha item is kept for reports when reCAPTCHA is
     * no longer configured, and that the item is excluded from the student-facing pages.
     */
    public function test_stored_hasvalue_kept_but_item_hidden_from_pages(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course]);
        $feedbackgenerator = $this->getDataGenerator()->get_plugin_generator('mod_feedback');

        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $item = $feedbackgenerator->create_item_captcha($feedback);
        $this->assertEquals(1, $item->hasvalue);

        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');

        $cm = get_fast_modinfo($course)->instances['feedback'][$feedback->id];
        $structure = new mod_feedback_structure($feedback, $cm);

        // Reports keep the stored hasvalue: the captcha is still counted and numbered.
        $items = $structure->get_items();
        $this->assertEquals(1, $items[$item->id]->hasvalue);
        $this->assertEquals(1, $items[$item->id]->itemnr);

        // The student-facing pages do not contain the captcha item.
        $completion = new mod_feedback_completion($feedback, $cm, $course->id);
        $pageitems = array_merge(...$completion->get_pages());
        $this->assertNotContains($item->id, array_column($pageitems, 'id'));
    }

    /**
     * Test that a page which only contains an unconfigured captcha item is dropped from the pages.
     */
    public function test_captcha_only_page_is_skipped(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course]);
        $feedbackgenerator = $this->getDataGenerator()->get_plugin_generator('mod_feedback');

        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $feedbackgenerator->create_item_textfield($feedback);
        $feedbackgenerator->create_item_pagebreak($feedback);
        $item = $feedbackgenerator->create_item_captcha($feedback);
        $feedbackgenerator->create_item_pagebreak($feedback);
        $feedbackgenerator->create_item_textfield($feedback);
        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');

        $cm = get_fast_modinfo($course)->instances['feedback'][$feedback->id];
        $completion = new mod_feedback_completion($feedback, $cm, $course->id);
        $pages = $completion->get_pages();

        // The captcha is not on any page, and the page that only contained it is dropped,
        // so the two textfield pages follow each other directly.
        $this->assertCount(2, $pages);
        foreach ($pages as $pageitems) {
            $this->assertNotContains($item->id, array_column($pageitems, 'id'));
            $this->assertNotEmpty($pageitems);
        }
        $this->assertEquals(1, $completion->get_next_page(0, false));
    }

    /**
     * Test that a feedback whose only item is an unconfigured captcha is considered empty.
     */
    public function test_is_empty_ignores_unconfigured_items(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course]);
        $feedbackgenerator = $this->getDataGenerator()->get_plugin_generator('mod_feedback');

        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $feedbackgenerator->create_item_captcha($feedback);
        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');

        $cm = get_fast_modinfo($course)->instances['feedback'][$feedback->id];
        $structure = new mod_feedback_structure($feedback, $cm);
        $this->assertTrue($structure->is_empty());

        // With another visible item the feedback is not empty anymore.
        $feedbackgenerator->create_item_textfield($feedback);
        $structure = new mod_feedback_structure($feedback, $cm);
        $this->assertFalse($structure->is_empty());
    }

    /**
     * Test that the get_items webservice keeps the captcha for users with report capabilities
     * but does not return it to students when reCAPTCHA is not configured.
     */
    public function test_get_items_webservice_filters_unconfigured_captcha_for_students(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->getDataGenerator()->enrol_user($student->id, $course->id);
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course]);
        $feedbackgenerator = $this->getDataGenerator()->get_plugin_generator('mod_feedback');

        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $feedbackgenerator->create_item_captcha($feedback);
        $feedbackgenerator->create_item_textfield($feedback);
        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');

        // Students do not get the unconfigured captcha in the download.
        $this->setUser($student);
        $items = \mod_feedback_external::get_items($feedback->id, $course->id);
        $types = array_column($items['items'], 'typ');
        $this->assertNotContains('captcha', $types);
        $this->assertContains('textfield', $types);

        // Users with report capabilities keep it (the stored hasvalue is used for reports).
        $this->setUser($teacher);
        $items = \mod_feedback_external::get_items($feedback->id, $course->id);
        $types = array_column($items['items'], 'typ');
        $this->assertContains('captcha', $types);
        $this->assertContains('textfield', $types);
    }

    /**
     * Test that a feedback with a captcha item which is no longer configured can still be completed.
     */
    public function test_completion_with_unconfigured_captcha(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course]);
        $feedbackgenerator = $this->getDataGenerator()->get_plugin_generator('mod_feedback');

        // Create the captcha item while reCAPTCHA is configured (hasvalue stored as 1).
        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $feedbackgenerator->create_item_captcha($feedback);

        // Remove the keys afterwards, simulating a site where reCAPTCHA is later disabled.
        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');

        $cm = get_fast_modinfo($course)->instances['feedback'][$feedback->id];
        $completion = new mod_feedback_completion($feedback, $cm, $course->id);

        // The captcha is not rendered, so there is no incomplete page left.
        $this->assertNull($completion->get_next_page(0));
    }

    /**
     * Test the full completion of a feedback with an unconfigured captcha item.
     */
    public function test_full_completion_with_unconfigured_captcha(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course]);
        $feedbackgenerator = $this->getDataGenerator()->get_plugin_generator('mod_feedback');

        // Create the captcha item while reCAPTCHA is configured, then remove the keys.
        set_config('recaptchapublickey', 'publickey');
        set_config('recaptchaprivatekey', 'privatekey');
        $item = $feedbackgenerator->create_item_captcha($feedback);
        $textfield = $feedbackgenerator->create_item_textfield($feedback);
        set_config('recaptchapublickey', '');
        set_config('recaptchaprivatekey', '');

        $this->setUser($user);

        $cm = get_fast_modinfo($course)->instances['feedback'][$feedback->id];
        $completion = new mod_feedback_completion($feedback, $cm, $course->id);
        $this->assertTrue($completion->can_complete());
        $this->assertTrue($completion->can_submit());

        $_POST = mod_feedback_complete_form::mock_ajax_submit([
            'gopage' => 0,
            'textfield_' . $textfield->id => 'Test answer',
            'savevalues' => get_string('save_entries', 'feedback'),
        ]);
        $urltogo = $completion->process_page(0);
        $this->assertNull($urltogo);
        $this->assertTrue($completion->just_completed());

        // The visible item stores its value, the hidden captcha item must not store a response value.
        $this->assertCount(1, $DB->get_records('feedback_completed', ['feedback' => $feedback->id]));
        $this->assertCount(0, $DB->get_records('feedback_value', ['item' => $item->id]));
        $this->assertCount(0, $DB->get_records('feedback_valuetmp', ['item' => $item->id]));
        $this->assertCount(1, $DB->get_records('feedback_value', ['item' => $textfield->id]));
    }
}
