<?php

declare(strict_types=1);

use App\Actions\Taxes\AddQuebecTaxes;
use DragonCode\LaravelDeployOperations\Operation;

/** TPS and TVQ, with TVQ on every category from 15 February 2027. */
return new class extends Operation
{
    public function __invoke(): void
    {
        AddQuebecTaxes::run();
    }
};
