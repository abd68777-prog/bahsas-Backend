<?php

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

arch('no debugging calls are left in the code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die'])
    ->not->toBeUsed();

arch('money never goes through float functions (use App\Support\Money)')
    ->expect(['floatval', 'round', 'number_format'])
    ->not->toBeUsed();

arch('PHP preset')->preset()->php();

arch('models are Eloquent models with a factory')
    ->expect('App\Models')
    ->toExtend(Model::class)
    ->toUseTrait(HasFactory::class);
