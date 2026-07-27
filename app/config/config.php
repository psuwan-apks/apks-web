<?php

// Load all per-deployment settings (OAuth, DB, app identity, timezone, language).
// This is the ONLY file you need to edit when cloning this application.
require_once __DIR__ . '/app.config.php';

// Set timezone from central config
date_default_timezone_set(APP_TIMEZONE);

$config = [
    'PATH_TO_MODEL' => APPLICATION_PATH . DS . 'model' . DS,
    'PATH_TO_VIEW'  => APPLICATION_PATH . DS . 'view'  . DS,
    'PATH_TO_LANG'  => APPLICATION_PATH . DS . 'lang'  . DS,
    'PATH_TO_DATA'  => APPLICATION_PATH . DS . 'data'  . DS,
    'PATH_TO_PDF'   => APPLICATION_PATH . DS . 'pdf'   . DS,
    'PATH_TO_LIB'   => APPLICATION_PATH . DS . 'lib'   . DS,
    // OAuth — values come from app.config.php
    'OAUTH_CLIENT_ID'     => OAUTH_CLIENT_ID,
    'OAUTH_CLIENT_SECRET' => OAUTH_CLIENT_SECRET,
    'OAUTH_PROVIDER_URL'  => OAUTH_PROVIDER_URL,
];

include_once $config['PATH_TO_LIB'] . 'functions.php';
include_once $config['PATH_TO_LIB'] . 'functions-mysql.php';
include_once $config['PATH_TO_LIB'] . 'functions-datetime.php';
include_once $config['PATH_TO_LIB'] . 'functions-lang.php';
/* include_once $config['PATH_TO_LIB'] . 'fpdf19' . DS . 'fpdf.php'; */
include_once $config['PATH_TO_LIB'] . 'tcpdf' . DS . 'tcpdf.php';