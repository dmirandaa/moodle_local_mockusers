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
 * Web service function and service definitions.
 *
 * @package   local_mockusers
 * @copyright 2026 Mock Data Generator
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// List of all available web service functions in this plugin.
$functions = [
    'local_mockusers_create_mock_users' => [
        'classname'     => 'local_mockusers_external',
        'methodname'    => 'create_mock_users',
        'classpath'     => 'local/mockusers/externallib.php',
        'description'   => 'Creates a given number of mock users with unique names and email addresses.',
        'type'          => 'write',
        'capabilities'  => 'moodle/user:create',
        'ajax'          => false,
        'loginrequired' => true,
    ],
];

// Pre-built external services (optional convenience service; admins can also build their own).
$services = [
    'Mock User Generator Service' => [
        'functions'       => ['local_mockusers_create_mock_users'],
        'restrictedusers' => 1,
        'enabled'         => 1,
        'shortname'       => 'mock_user_generator',
    ],
];
