<?php

namespace App\Console\Commands;

use App\Support\DemoAccess;
use App\Support\DemoSchool;
use Illuminate\Console\Command;

class CreateSchoolDemo extends Command
{
    protected $signature = 'school:demo {--json : Print the generated local credentials as JSON}';

    protected $description = 'Create a synthetic school in a new, dedicated local SQLite file';

    public function handle(DemoSchool $school): int
    {
        $path = config('database.connections.sqlite.database');
        if (! DemoAccess::enabled() || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.url') || ! config('database.connections.sqlite.foreign_key_constraints')
            || ! is_string($path) || basename($path) !== 'meridian-demo.sqlite'
            || realpath(dirname($path)) !== realpath(database_path())) {
            $this->error('Use an opted-in local loopback configuration and the dedicated database/meridian-demo.sqlite file.');

            return self::FAILURE;
        }

        if (file_exists($path) || is_link($path)) {
            $this->error('The demo database already exists. Leave it in place or move it aside before creating another one.');

            return self::FAILURE;
        }
        $file = @fopen($path, 'x');
        if ($file === false) {
            $this->error('Could not create a new demo database.');

            return self::FAILURE;
        }
        fclose($file);

        if ($this->callSilent('migrate', ['--force' => true]) !== self::SUCCESS) {
            $this->error('The demo migration failed. Inspect the dedicated file before trying again.');

            return self::FAILURE;
        }
        $credentials = $school->create();
        if ($this->option('json')) {
            $this->line(json_encode($credentials, JSON_THROW_ON_ERROR));
        } else {
            $this->info('Synthetic demo created. These passwords are shown once and work only in the local demo.');
            $this->table(['Role', 'Email', 'Password'], $credentials);
        }

        return self::SUCCESS;
    }
}
