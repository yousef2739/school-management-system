<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

class AcademicWrite
{
    public static function transaction(Closure $write): mixed
    {
        $connection = DB::connection();

        return $connection->transaction(function () use ($connection, $write) {
            if ($connection->getDriverName() === 'sqlite') {
                // SQLite ignores row locks. Acquire its writer lock before any reads.
                $connection->table('classes')->whereRaw('1 = 0')->update([
                    'nbrStud' => $connection->raw('nbrStud'),
                ]);
            }

            return $write();
        }, 5);
    }
}
