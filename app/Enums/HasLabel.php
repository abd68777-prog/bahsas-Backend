<?php

namespace App\Enums;

/**
 * Every status and type enum has an Arabic display label from the requirements document.
 */
interface HasLabel
{
    public function label(): string;
}
