<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$autoload['packages'] = array();
$autoload['libraries'] = array('Hash_helper', 'database', 'session', 'form_validation', 'encryption', 'TanggalHelper', 'ApiHelper');
$autoload['drivers'] = array();
$autoload['helper'] = array('url', 'form', 'cookie', 'Jwt_helper');
$autoload['config'] = array();
$autoload['language'] = array();
$autoload['model'] = array();