<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['category', 'name'])]
class Topic extends Model
{
    public function label(): string
    {
        return "{$this->category} · {$this->name}";
    }
}
