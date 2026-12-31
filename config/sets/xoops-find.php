<?php

declare(strict_types=1);

/**
 * rector-xoops: rules that FIND places a person has to look at. They write a comment and change no code.
 *
 * To get only a list, run it alone with --dry-run:
 *
 *     ->withSets([Xoops\Rector\Set\XoopsSetList::XOOPS_FIND])
 *
 * @license GPL-2.0-or-later
 */

use Rector\Config\RectorConfig;
use Xoops\Rector\Rules\MarkGroupByToCheckRector;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rules([
        MarkGroupByToCheckRector::class, // queries that MySQL refuses with error 1055
    ]);
};
