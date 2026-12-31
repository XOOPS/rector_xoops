<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\MarkGroupByToCheckRector;

return RectorConfig::configure()->withRules([MarkGroupByToCheckRector::class]);
