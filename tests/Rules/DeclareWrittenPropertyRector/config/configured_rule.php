<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\DeclareWrittenPropertyRector;

return RectorConfig::configure()->withRules([DeclareWrittenPropertyRector::class]);
