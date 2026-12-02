<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/*
| Baza za SOSCLE (CodeIgniter 3). Retci s dvostrukim navodnicima su namjerno takvi:
| web instalacija (controllers/Instalacija.php) prepisuje samo njih.
| U Dockeru podaci dolaze iz okoline (deploy/.env), vidi blok na kraju.
*/
$active_group = 'default';
$query_builder = TRUE;

$db['default']['dsn'] = '';
$db['default']['hostname'] = "localhost";
$db['default']['username'] = "root";
$db['default']['password'] = "";
$db['default']['database'] = "soscle";
$db['default']['dbdriver'] = 'mysqli';
$db['default']['dbprefix'] = '';
$db['default']['pconnect'] = FALSE;
$db['default']['db_debug'] = (ENVIRONMENT !== 'production');
$db['default']['cache_on'] = FALSE;
$db['default']['cachedir'] = '';
$db['default']['char_set'] = 'utf8';
$db['default']['dbcollat'] = 'utf8_general_ci';
$db['default']['swap_pre'] = '';
$db['default']['encrypt'] = FALSE;
$db['default']['compress'] = FALSE;
$db['default']['stricton'] = FALSE;
$db['default']['failover'] = array();
$db['default']['save_queries'] = (ENVIRONMENT !== 'production');

// Docker: podaci za bazu iz okoline (deploy/.env), pa lozinka nije u repozitoriju.
if (getenv('SOSCLE_DB_HOST')) {
	$db['default']['hostname'] = getenv('SOSCLE_DB_HOST');
	$db['default']['username'] = getenv('SOSCLE_DB_USER');
	$db['default']['password'] = getenv('SOSCLE_DB_PASSWORD');
	$db['default']['database'] = getenv('SOSCLE_DB_NAME');
}
