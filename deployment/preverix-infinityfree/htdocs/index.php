<?php
declare(strict_types=1);

require __DIR__ . '/private/deploy_gate.php';
preverix_deploy_gate();
require __DIR__ . '/private/app/public/index.php';
