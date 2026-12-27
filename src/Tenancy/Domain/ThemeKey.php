<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

enum ThemeKey: string
{
    case Editorial = 'editorial';
    case Patrimonio = 'patrimonio';
    case Atlas = 'atlas';
}
