<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\WhileListFetchToRowVariableRector;

return RectorConfig::configure()->withRules([WhileListFetchToRowVariableRector::class]);
