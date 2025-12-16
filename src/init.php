<?php
declare(strict_types=1);

use Pageflow\Pageflow;

const APPLICATION_ROOT_DIRECTORY = __DIR__ . '/..';
require APPLICATION_ROOT_DIRECTORY . '/vendor/autoload.php';
$pageflow = new Pageflow();
$pageflow->init();

$dotEnv = $pageflow->getDotEnv();
$dotEnv->required([
    'SITE_NAME',
    'CUSTOMER_SERVICE_EMAIL',
    'CUSTOMER_SERVICE_PHONE',
])->notEmpty();
$dotEnv->ifPresent([
    'FACEBOOK_USERNAME',
    'INSTAGRAM_USERNAME',
    'PINTEREST_USERNAME',
])->notEmpty();
