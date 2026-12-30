<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $team_id
 * @property string $name
 */
class Skill extends Model
{
    public $timestamps = false;

    protected $fillable = ['team_id', 'name'];
}
