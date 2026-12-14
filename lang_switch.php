<?php
/**
 * Language Switcher Handler
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */
require_once dirname(__FILE__) . '/config/config.php';

$lang = isset($_GET['lang']) ? sanitize($_GET['lang']) : 'id';
if (in_array($lang, array('id', 'en'))) {
    $_SESSION['app_lang'] = $lang;
}

$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : url('');
header("Location: " . $referer);
exit;
