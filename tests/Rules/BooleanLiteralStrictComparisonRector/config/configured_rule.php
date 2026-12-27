<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\BooleanLiteralStrictComparisonRector;

return RectorConfig::configure()->withRules([BooleanLiteralStrictComparisonRector::class]);
