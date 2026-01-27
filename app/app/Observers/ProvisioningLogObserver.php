<?php

namespace App\Observers;

use App\Models\ProvisioningLog;

class ProvisioningLogObserver
{
    public function created(ProvisioningLog $log): void
    {
        $log->provisioning->broadcastUpdatedDebounced(1);
    }
}
