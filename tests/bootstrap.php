<?php
declare(strict_types=1);

/**
 * Test runner bootstrap.
 *
 * Add additional configuration/setup your application needs when running
 * unit tests in this file.
 */

use Cake\Cache\Cache;
use Cake\Core\Configure;
use Cake\Utility\Security;
use Migrations\TestSuite\Migrator;

// Prevents App\Alert\Alert from sending messages to Slack while tests run
define('PHPUNIT_RUNNING', true);

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/config/bootstrap.php';

if (!Configure::read('App.fullBaseUrl')) {
    Configure::write('App.fullBaseUrl', 'http://localhost');
}

// The cookie middleware requires a key, which a fresh checkout (such as in CI) doesn't have configured
if (!Configure::read('Security.cookieKey')) {
    Configure::write('Security.cookieKey', Security::randomString(64));
}

Cache::disable();

// Build the test database schema from the app's migrations. Fixtures only insert records.
(new Migrator())->run();
