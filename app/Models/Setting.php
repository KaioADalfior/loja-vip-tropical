<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configurações públicas da loja (chave/valor). Não armazenar segredos.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];
}
