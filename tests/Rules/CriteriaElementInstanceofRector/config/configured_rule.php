<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\CriteriaElementInstanceofRector;

return RectorConfig::configure()->withRules([CriteriaElementInstanceofRector::class]);
