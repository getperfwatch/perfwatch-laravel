<?php

namespace PerfWatch\Laravel\Http;

use PerfWatch\Laravel\PerfWatchException;

interface Transport
{
    /**
     * @param  array<string, scalar>  $query
     *
     * @throws PerfWatchException when PerfWatch can't be reached or isn't set up
     */
    public function get(string $path, array $query): Response;

    /** Identifies the server and token, so that figures cached for one are never shown for another. */
    public function identity(): string;
}
