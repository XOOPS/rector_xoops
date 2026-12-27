<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\AssignmentBeforeOrExitRector;

return RectorConfig::configure()->withRules([AssignmentBeforeOrExitRector::class]);
