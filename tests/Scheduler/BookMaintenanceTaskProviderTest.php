<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Scheduler;

use c975L\BookBundle\Scheduler\BookMaintenanceTaskProvider;
use c975L\ConfigBundle\Scheduler\MaintenanceTask;
use PHPUnit\Framework\TestCase;

// The commands a site installing the catalog gets run on their own, nothing to add to its schedule
class BookMaintenanceTaskProviderTest extends TestCase
{
    public function testTheCatalogSchedulesItsNightlyCommands(): void
    {
        $commands = array_map(static fn (MaintenanceTask $task): string => $task->command, new BookMaintenanceTaskProvider()->getMaintenanceTasks());

        $this->assertSame(['c975l:book:release-alerts:send', 'c975l:book:publish --pending', 'c975l:book:apple:deliver', 'c975l:book:apple:link'], $commands);
    }
}
