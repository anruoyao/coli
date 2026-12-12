<?php

namespace App\Events\Contests;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class ContestResultsChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(private string $slug) {}

    public function broadcastOn(): Channel
    {
        return new Channel('contests.'.$this->slug);
    }

    public function broadcastAs(): string
    {
        return 'contest.results.changed';
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
