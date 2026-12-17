<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Manufacturer extends BaseModel
{
    protected string $tableName = 'manufacturers';

    public function mpns(): HasMany
    {
        return $this->hasMany(MaterialMpn::class, 'manufacturer_id');
    }
}
