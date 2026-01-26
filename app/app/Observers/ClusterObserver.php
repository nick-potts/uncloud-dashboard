<?php

namespace App\Observers;

use App\Models\Cluster;

class ClusterObserver
{
    public function created(Cluster $cluster): void
    {
        $cluster->workspace->broadcastUpdated();
    }

    public function updated(Cluster $cluster): void
    {
        $cluster->workspace->broadcastUpdated();
    }
}
