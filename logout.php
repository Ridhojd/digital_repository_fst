<?php
/**
 * Logout Handler
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/lang.php';
require_once dirname(__FILE__) . '/includes/auth.php';

logout_user();
set_flash('success', __('alert_logout_success'));
redirect('index.php');
