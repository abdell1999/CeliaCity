<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

enum ItineraryDifficulty: string
{
    case Easy = 'easy';
    case Moderate = 'moderate';
    case Hard = 'hard';
}
