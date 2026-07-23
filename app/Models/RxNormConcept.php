<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A row of the local RxNorm mirror. Read-only as far as the app is concerned —
 * `php artisan rxnorm:sync` owns this table.
 */
class RxNormConcept extends Model
{
    protected $table      = 'rxnorm_concepts';
    protected $primaryKey = 'rxcui';
    public    $incrementing = false;
    protected $keyType    = 'string';

    protected $fillable = ['rxcui', 'name', 'tty'];
}
