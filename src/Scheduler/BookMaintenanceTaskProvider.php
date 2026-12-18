<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Scheduler;

use c975L\ConfigBundle\Scheduler\MaintenanceTask;
use c975L\ConfigBundle\Scheduler\MaintenanceTaskProviderInterface;

// The commands this bundle needs run on a cadence: a site installing the catalog gets them scheduled, one removing it stops running them, and neither has anything to edit in its own MaintenanceSchedule
class BookMaintenanceTaskProvider implements MaintenanceTaskProviderInterface
{
    public function getMaintenanceTasks(): array
    {
        return [
            // Release alerts, nightly: a book or a planche is dated to the day, so it comes out at 00:00 and the first run of the night tells everyone waiting
            new MaintenanceTask('# #(1-3) * * *', 'c975l:book:release-alerts:send'),
            // New versions waiting for their day, nightly and before the alerts: the book set aside and rewritten at 00:00 is the one the alerts announce
            new MaintenanceTask('# 0 * * *', 'c975l:book:publish --pending'),
            // Ebooks ticked "Apple" whose files changed, nightly once the new versions are in: a site not set up for Apple Books sends nothing
            new MaintenanceTask('# #(2-5) * * *', 'c975l:book:apple:deliver'),
            // Apple Books links of the books Apple has started selling, nightly once the new ones are out: a book Apple is still checking gets it on a later night
            new MaintenanceTask('# #(6-7) * * *', 'c975l:book:apple:link'),
        ];
    }
}
