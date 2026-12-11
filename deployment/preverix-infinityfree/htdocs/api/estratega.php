<?php
declare(strict_types=1);

require dirname(__DIR__) . '/private/deploy_gate.php';
preverix_deploy_gate();
require dirname(__DIR__) . '/private/app/api/estratega.php';
