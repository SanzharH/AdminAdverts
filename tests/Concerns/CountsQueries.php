<?php

namespace Tests\Concerns;

use Closure;
use Illuminate\Support\Facades\DB;

trait CountsQueries
{
    /** Выполняет $callback и возвращает число SQL-запросов, сделанных за это время. */
    protected function countQueries(Closure $callback): int
    {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $callback();

        return $count;
    }
}
