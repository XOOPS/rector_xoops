<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\ListFetchWithNullRowRector;

return RectorConfig::configure()->withRules([ListFetchWithNullRowRector::class]);
