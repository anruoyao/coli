<?php

namespace App\Events\User\Tag;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class TaggedPostPublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $postId) {}
}
