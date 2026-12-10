<?php

namespace App\Models\Legacy;

use Illuminate\Database\Eloquent\Model;

/**
 * Comune (tabella comuni di dropediarete).
 *
 * @property int $id
 * @property string $nome
 * @property int $id_provincia
 */
class Comune extends Model
{
    use SolaLettura;

    protected $connection = 'dropediarete';

    protected $table = 'comuni';

    public $timestamps = false;

    protected $guarded = ['*'];
}
