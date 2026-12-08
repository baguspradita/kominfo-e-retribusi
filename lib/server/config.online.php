<?php
ini_set('display_errors', '0');

if (!defined('APP_ROOT_FOLDER')) define('APP_ROOT_FOLDER', 'basefw');

if (!defined('DB_FW_HOST')) define('DB_FW_HOST', 'localhost');
if (!defined('DB_FW_DRIVER')) define('DB_FW_DRIVER', 'mysql');
if (!defined('DB_FW_NAME')) define('DB_FW_NAME', 'basefw_eretribusi');
if (!defined('DB_FW_USER')) define('DB_FW_USER', 'root');
if (!defined('DB_FW_PASSWORD')) define('DB_FW_PASSWORD', '');

if (!defined('DB_DATA_USING_MYSQL')) define('DB_DATA_USING_MYSQL', true);
if (!defined('DB_DATA_USING_ORACLE')) define('DB_DATA_USING_ORACLE', false);

if (DB_DATA_USING_MYSQL) {
    if (!defined('DB_DATA_HOST')) define('DB_DATA_HOST', 'localhost');
    if (!defined('DB_DATA_NAME')) define('DB_DATA_NAME', DB_FW_NAME);
    if (!defined('DB_DATA_USER')) define('DB_DATA_USER', DB_FW_USER);
    if (!defined('DB_DATA_PASSWORD')) define('DB_DATA_PASSWORD', DB_FW_PASSWORD);
}

if (DB_DATA_USING_ORACLE) {
    if (!defined('DB_ORA_USER')) define('DB_ORA_USER', 'user');
    if (!defined('DB_ORA_PWD')) define('DB_ORA_PWD', 'password');
    if (!defined('DB_ORA_PORT')) define('DB_ORA_PORT', '1521');
    if (!defined('DB_ORA_CONN_STR')) define('DB_ORA_CONN_STR', '(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=127.0.0.1)(PORT=1521))(CONNECT_DATA=(SERVICE_NAME=XE)))');
}
