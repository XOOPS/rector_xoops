<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\RequestLoopToNamedVariablesRector;

return RectorConfig::configure()->withRules([RequestLoopToNamedVariablesRector::class]);
