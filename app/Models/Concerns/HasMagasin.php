<?php

namespace App\Models\Concerns;

use App\Support\Magasins;

/** A document made in a store remembers which one (2026-12-20); with one store the column stays empty. */
trait HasMagasin
{
    protected static function bootHasMagasin(): void
    {
        static::creating(function ($model) {
            if (is_null($model->getAttribute('magasin_id'))) {
                $model->setAttribute('magasin_id', Magasins::activeId());
            }
        });
    }
}
