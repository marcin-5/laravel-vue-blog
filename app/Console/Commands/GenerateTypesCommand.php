<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('types:generate {--with-form : Generate form helper variants}')]
#[Description('Generate TypeScript contracts and Wayfinder definitions')]
class GenerateTypesCommand extends Command
{
    public function handle(): int
    {
        $transformResult = $this->call('typescript:transform');

        if ($transformResult !== self::SUCCESS) {
            return $transformResult;
        }

        $options = $this->option('with-form') ? ['--with-form' => true] : [];

        return $this->call('wayfinder:generate-app', $options);
    }
}
