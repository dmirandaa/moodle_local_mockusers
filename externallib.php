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
 * External (web service) function library.
 *
 * @package   local_mockusers
 * @copyright 2026 Mock Data Generator
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once($CFG->dirroot . '/lib/enrollib.php');
require_once($CFG->dirroot . '/group/lib.php');

/**
 * External function class for the local_mockusers plugin.
 */
class local_mockusers_external extends external_api {

    // -----------------------------------------------------------------------
    // Pool of fake first names and last names used for mock user generation.
    // 60 first names × 60 last names = 3 600 unique full-name combinations,
    // which comfortably covers the maximum allowed batch size of 500.
    // -----------------------------------------------------------------------

    /** @var string[] Pool of fake first names. */
    private static $firstnames = [
        'Alice', 'Bob', 'Carol', 'David', 'Eve', 'Frank', 'Grace', 'Hank',
        'Irene', 'Jack', 'Karen', 'Leo', 'Mia', 'Noah', 'Olivia', 'Paul',
        'Quinn', 'Rachel', 'Sam', 'Tina', 'Uma', 'Victor', 'Wendy', 'Xander',
        'Yara', 'Zane', 'Amber', 'Brian', 'Clara', 'Dylan', 'Elena', 'Felix',
        'Gina', 'Hugo', 'Isla', 'Jake', 'Kylie', 'Liam', 'Maya', 'Nate',
        'Opal', 'Pedro', 'Rose', 'Sean', 'Tara', 'Uri', 'Vera', 'Will',
        'Xena', 'Yvonne', 'Zack', 'Aria', 'Blake', 'Chloe', 'Dean', 'Ellie',
        'Finn', 'Hailey', 'Ivan', 'Julia',
    ];

    /** @var string[] Pool of fake last names. */
    private static $lastnames = [
        'Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller',
        'Davis', 'Martinez', 'Hernandez', 'Lopez', 'Wilson', 'Anderson',
        'Thomas', 'Taylor', 'Moore', 'Jackson', 'Martin', 'Lee', 'Perez',
        'Thompson', 'White', 'Harris', 'Sanchez', 'Clark', 'Ramirez', 'Lewis',
        'Robinson', 'Walker', 'Young', 'Allen', 'King', 'Wright', 'Scott',
        'Torres', 'Nguyen', 'Hill', 'Flores', 'Green', 'Adams', 'Nelson',
        'Baker', 'Hall', 'Rivera', 'Campbell', 'Mitchell', 'Carter', 'Roberts',
        'Gomez', 'Phillips', 'Evans', 'Turner', 'Diaz', 'Parker', 'Cruz',
        'Edwards', 'Collins', 'Reyes', 'Stewart', 'Morris',
    ];

    // -----------------------------------------------------------------------
    // create_mock_users
    // -----------------------------------------------------------------------

    /**
     * Parameter definition for create_mock_users.
     *
     * @return external_function_parameters
     */
    public static function create_mock_users_parameters() {
        return new external_function_parameters([
            'quantity' => new external_value(
                PARAM_INT,
                'Number of mock users to create. Must be between 1 and 500.',
                VALUE_REQUIRED
            ),
            'add_cpf'  => new external_value(
                PARAM_BOOL,
                'If true, check whether the custom profile field configured in CPF_FIELD_SHORTNAME ' .
                '(see .env) exists and, when it does, assign a unique valid Brazilian CPF to every created user.',
                VALUE_DEFAULT,
                false
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Optional course ID. When provided, every created user is enrolled in that ' .
                'course as a student using the default manual enrolment method.',
                VALUE_DEFAULT,
                0
            ),
            'groupid' => new external_value(
                PARAM_INT,
                'Optional group ID. When provided alongside a valid courseid, every enrolled ' .
                'user is also added to this group. The group must belong to the specified course.',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Creates mock users with unique names and fake valid email addresses.
     *
     * @param  int  $quantity Number of users to create (1–500).
     * @param  bool $add_cpf  When true and the custom profile field
     *                        "nationalId" exists, assigns a unique
     *                        valid Brazilian CPF to every created user.
     * @param  int  $courseid Optional course ID. When > 0 every created user
     *                        is enrolled as a student in that course.
     * @return array List of created user records.
     * @throws invalid_parameter_exception
     * @throws moodle_exception
     */
    public static function create_mock_users($quantity, $add_cpf = false, $courseid = 0, $groupid = 0) {
        global $CFG, $DB;

        // -------------------------------------------------------------------
        // 1. Validate caller context and parameters.
        // -------------------------------------------------------------------
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('moodle/user:create', $context);

        $params   = self::validate_parameters(
            self::create_mock_users_parameters(),
            ['quantity' => $quantity, 'add_cpf' => $add_cpf, 'courseid' => $courseid, 'groupid' => $groupid]
        );
        $quantity = (int)  $params['quantity'];
        $add_cpf  = (bool) $params['add_cpf'];
        $courseid = (int)  $params['courseid'];
        $groupid  = (int)  $params['groupid'];

        if ($quantity < 1 || $quantity > 500) {
            throw new invalid_parameter_exception(
                'quantity must be an integer between 1 and 500, got ' . $quantity . '.'
            );
        }

        // -------------------------------------------------------------------
        // 1c. Validate course and resolve the manual enrolment instance
        //     (when courseid was supplied).
        // -------------------------------------------------------------------
        $enrolinstance = null;
        $grouprecord   = null;
        if ($courseid > 0) {
            $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
            $coursecontext = context_course::instance($course->id);
            require_capability('enrol/manual:enrol', $coursecontext);

            // Find the enabled manual enrolment plugin instance for this course.
            $enrolinstance = $DB->get_record(
                'enrol',
                ['courseid' => $course->id, 'enrol' => 'manual', 'status' => ENROL_INSTANCE_ENABLED],
                '*',
                IGNORE_MISSING
            );

            if (!$enrolinstance) {
                throw new moodle_exception(
                    'error',
                    'local_mockusers',
                    '',
                    null,
                    'The course (id=' . $courseid . ') does not have an enabled manual enrolment instance.'
                );
            }

            // Validate the group when one was supplied.
            if ($groupid > 0) {
                $grouprecord = $DB->get_record('groups', ['id' => $groupid, 'courseid' => $course->id], '*', IGNORE_MISSING);
                if (!$grouprecord) {
                    throw new invalid_parameter_exception(
                        'Group (id=' . $groupid . ') does not exist or does not belong to course (id=' . $courseid . ').'
                    );
                }
            }
        } else if ($groupid > 0) {
            throw new invalid_parameter_exception(
                'groupid can only be used when a valid courseid is also provided.'
            );
        }

        // -------------------------------------------------------------------
        // 1c. Resolve the CPF custom profile field (if requested).
        //     We look up the field once here to avoid a DB query per user.
        // -------------------------------------------------------------------
        $cpffieldid = null;
        if ($add_cpf) {
            $cpffield = $DB->get_record(
                'user_info_field',
                ['shortname' => self::get_env('CPF_FIELD_SHORTNAME', 'nationalId')],
                'id',
                IGNORE_MISSING
            );
            if ($cpffield) {
                $cpffieldid = (int) $cpffield->id;
            }
            // If the field does not exist, $add_cpf effectively becomes a no-op
            // (we do not throw — callers can inspect the returned cpf values).
        }

        // -------------------------------------------------------------------
        // 2. Build a shuffled list of unique firstname+lastname pairs.
        //    This guarantees every user in the batch has a distinct full name
        //    without expensive per-iteration DB look-ups for the name itself.
        // -------------------------------------------------------------------
        $pairs = [];
        foreach (self::$firstnames as $fn) {
            foreach (self::$lastnames as $ln) {
                $pairs[] = [$fn, $ln];
            }
        }

        if ($quantity > count($pairs)) {
            throw new moodle_exception(
                'toomanyrequested',
                'local_mockusers',
                '',
                null,
                'Cannot generate ' . $quantity . ' unique full-name combinations. Maximum is ' . count($pairs) . '.'
            );
        }

        shuffle($pairs);
        $pairs = array_slice($pairs, 0, $quantity);

        // -------------------------------------------------------------------
        // 3. Create each user.
        // -------------------------------------------------------------------
        $created     = [];
        $usedcpfs    = [];   // track CPFs issued within this batch

        foreach ($pairs as $pair) {
            list($firstname, $lastname) = $pair;

            // Build a URL-safe base: e.g. "alice.smith"
            $base = strtolower(
                preg_replace('/[^a-z0-9]/i', '', $firstname) . '.' .
                preg_replace('/[^a-z0-9]/i', '', $lastname)
            );

            // Append a compact unique suffix so that even if the same
            // first+last name already exists in the site DB, the username
            // and e-mail remain unique.  uniqid() gives 13 hex chars; we
            // take the last 8 to keep things readable.
            $suffix   = substr(uniqid('', true), -8);
            $username = $base . '.' . $suffix;
            $email    = $base . '.' . $suffix . '@mockmail.example.com';

            // Guard against the astronomically unlikely collision in the DB.
            if ($DB->record_exists('user', ['username' => $username]) ||
                $DB->record_exists('user', ['email'    => $email])) {
                // Regenerate suffix and retry once.
                $suffix   = substr(uniqid('', true), -8);
                $username = $base . '.' . $suffix;
                $email    = $base . '.' . $suffix . '@mockmail.example.com';
            }

            // Build Moodle user object.
            $newuser                = new stdClass();
            $newuser->auth          = 'manual';
            $newuser->confirmed     = 1;
            $newuser->mnethostid    = $CFG->mnet_localhost_id;
            $newuser->lang          = $CFG->lang ?? 'en';
            $newuser->username      = $username;
            $newuser->firstname     = $firstname;
            $newuser->lastname      = $lastname;
            $newuser->email         = $email;
            // Password meets Moodle's default policy (upper, lower, digit, non-alpha).
            $newuser->password      = 'MockPass1!';

            // user_create_user() hashes the password, fires events, and
            // returns the new user's ID.
            $userid = user_create_user($newuser, true, false);

            // -----------------------------------------------------------
            // 3b. Assign CPF to the custom profile field (when applicable).
            // -----------------------------------------------------------
            $cpfvalue = '';
            if ($cpffieldid !== null) {
                // Generate a CPF that has not been used in this batch and
                // does not already exist in the profile data table.
                $attempts = 0;
                do {
                    $candidate = self::generate_cpf();
                    $attempts++;
                    if ($attempts > 200) {
                        // Safety valve — should never happen in practice.
                        throw new moodle_exception(
                            'error',
                            'local_mockusers',
                            '',
                            null,
                            'Could not generate a unique CPF after 200 attempts.'
                        );
                    }
                } while (
                    isset($usedcpfs[$candidate]) ||
                    $DB->record_exists('user_info_data', [
                        'fieldid' => $cpffieldid,
                        'data'    => $candidate,
                    ])
                );

                $usedcpfs[$candidate] = true;
                $cpfvalue             = $candidate;

                $DB->insert_record('user_info_data', (object) [
                    'userid'     => $userid,
                    'fieldid'    => $cpffieldid,
                    'data'       => $cpfvalue,
                    'dataformat' => 0,
                ]);
            }

            // -----------------------------------------------------------
            // 3c. Enrol the user as a student in the requested course.
            // -----------------------------------------------------------
            $enrolled     = false;
            $addedtogroup = false;
            if ($enrolinstance !== null) {
                $enrolplugin = enrol_get_plugin('manual');
                // Get the student role ID.
                $studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
                $enrolplugin->enrol_user(
                    $enrolinstance,
                    $userid,
                    $studentroleid,
                    time(),
                    0,  // 0 = no end date
                    ENROL_USER_ACTIVE
                );
                $enrolled = true;

                // Add the user to the group when one was specified.
                if ($grouprecord !== null) {
                    groups_add_member($grouprecord->id, $userid);
                    $addedtogroup = true;
                }
            }

            $created[] = [
                'id'               => (int) $userid,
                'username'         => $username,
                'firstname'        => $firstname,
                'lastname'         => $lastname,
                'email'            => $email,
                'cpf'              => $cpfvalue,
                'enrolled_in_course' => $enrolled,
                'added_to_group'     => $addedtogroup,
            ];
        }

        return $created;
    }

    // -----------------------------------------------------------------------
    // Environment / configuration helper
    // -----------------------------------------------------------------------

    /**
     * Reads a single key from the plugin's .env file.
     *
     * The file is parsed once per request and cached in a static variable.
     * Lines beginning with # are treated as comments and ignored.
     * Returns $default when the key is absent or the file is unreadable.
     *
     * @param  string $key     Variable name to look up.
     * @param  string $default Fallback value when the key is not found.
     * @return string
     */
    private static function get_env(string $key, string $default = ''): string {
        static $envvars = null;

        if ($envvars === null) {
            $envvars = [];
            $envfile = __DIR__ . '/.env';
            if (is_readable($envfile)) {
                foreach (file($envfile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#') {
                        continue;
                    }
                    $parts = explode('=', $line, 2);
                    if (count($parts) === 2) {
                        $envvars[trim($parts[0])] = trim($parts[1]);
                    }
                }
            }
        }

        return isset($envvars[$key]) ? $envvars[$key] : $default;
    }

    // -----------------------------------------------------------------------
    // CPF helper
    // -----------------------------------------------------------------------

    /**
     * Generates a single valid Brazilian CPF number in the formatted form
     * XXX.XXX.XXX-DD.  The two check digits are calculated according to the
     * official Receita Federal algorithm.
     *
     * Known invalid all-same-digit sequences (e.g. 111.111.111-11) are
     * rejected and regenerated automatically.
     *
     * @return string Formatted CPF, e.g. "123.456.789-09".
     */
    private static function generate_cpf(): string {
        do {
            // Generate 9 random base digits.
            $d = [];
            for ($i = 0; $i < 9; $i++) {
                $d[] = random_int(0, 9);
            }

            // Reject all-same-digit sequences (officially invalid).
            $allsame = (count(array_unique($d)) === 1);

            if ($allsame) {
                continue;
            }

            // First check digit.
            $sum = 0;
            for ($i = 0; $i < 9; $i++) {
                $sum += $d[$i] * (10 - $i);
            }
            $r1  = ($sum * 10) % 11;
            $d[] = ($r1 >= 10) ? 0 : $r1;

            // Second check digit.
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += $d[$i] * (11 - $i);
            }
            $r2  = ($sum * 10) % 11;
            $d[] = ($r2 >= 10) ? 0 : $r2;

        } while ($allsame);

        return sprintf(
            '%d%d%d%d%d%d%d%d%d%d%d',
            $d[0], $d[1], $d[2],
            $d[3], $d[4], $d[5],
            $d[6], $d[7], $d[8],
            $d[9], $d[10]
        );
    }

    /**
     * Return value definition for create_mock_users.
     *
     * @return external_multiple_structure
     */
    public static function create_mock_users_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id'        => new external_value(PARAM_INT,  'Moodle internal user ID.'),
                'username'  => new external_value(PARAM_TEXT, 'Generated username.'),
                'firstname' => new external_value(PARAM_TEXT, 'User first name.'),
                'lastname'  => new external_value(PARAM_TEXT, 'User last name.'),
                'email'     => new external_value(PARAM_TEXT, 'Unique fake email address.'),
                'cpf'       => new external_value(
                    PARAM_TEXT,
                    'Brazilian CPF assigned to the user (digits only, e.g. "12345678909"). ' .
                    'Empty string when add_cpf was false or the custom profile ' .
                    'field configured in CPF_FIELD_SHORTNAME (see .env) does not exist.',
                    VALUE_OPTIONAL
                ),
                'enrolled_in_course' => new external_value(
                    PARAM_BOOL,
                    'True if the user was successfully enrolled in the requested course as a student.',
                    VALUE_OPTIONAL
                ),
                'added_to_group' => new external_value(
                    PARAM_BOOL,
                    'True if the user was successfully added to the specified group.',
                    VALUE_OPTIONAL
                ),
            ])
        );
    }
}
