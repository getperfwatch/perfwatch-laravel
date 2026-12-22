<?php

namespace PerfWatch\Laravel;

use Illuminate\Contracts\Auth\Access\Gate;

/** Who can see what. Everything that draws figures asks here first. */
final class Access
{
    public function __construct(private readonly Gate $gate) {}

    /** Can this user see PerfWatch figures at all? No, until the app defines the "viewPerfWatch" gate. */
    public function allowed(): bool
    {
        return $this->gate->has('viewPerfWatch') && $this->gate->allows('viewPerfWatch');
    }

    /** Can this user see this site? Yes if they can see PerfWatch, unless the app defines "viewPerfWatchSite". */
    public function allowsSite(int $site, string $server): bool
    {
        return $this->allowed()
            && (! $this->gate->has('viewPerfWatchSite') || $this->gate->allows('viewPerfWatchSite', [$site, $server]));
    }
}
