<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\NumberFunctionWithFloatRector;

return RectorConfig::configure()->withRules([NumberFunctionWithFloatRector::class]);
