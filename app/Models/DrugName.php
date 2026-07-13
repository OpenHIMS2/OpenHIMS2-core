<?php

namespace App\Models;

use App\Models\Concerns\HasConceptMappings;
use Illuminate\Database\Eloquent\Model;

class DrugName extends Model
{
    use HasConceptMappings;

    protected $fillable = ['name'];

    public function default()
    {
        return $this->hasOne(DrugNameDefault::class, 'drug_name_id');
    }

    public function conceptText(): string
    {
        return $this->name;
    }

    /** The RxNorm coding for this drug, if it has been mapped. */
    public function rxnorm(): ?ConceptMapping
    {
        return $this->primaryMapping('rxnorm');
    }
}
