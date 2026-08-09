<?php
/**
 * Vercel PHP entry point.
 * Vercel requires PHP functions inside the /api/ directory.
 * This file is the only PHP function — it re-routes everything
 * to the main application sitting in the parent directory.
 */
chdir(dirname(__DIR__));
$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/index.php';
require dirname(__DIR__) . '/index.php';
