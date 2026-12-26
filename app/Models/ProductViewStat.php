<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Visualizações de um produto em um dia (agregadas, sem dados pessoais). */
class ProductViewStat extends Model
{
    public $timestamps = false;

    /** A coluna "date" guarda apenas a data (AAAA-MM-DD), igual ao que o rastreador grava. */
    protected $dateFormat = 'Y-m-d';

    protected $fillable = ['product_id', 'date', 'views'];

    protected function casts(): array
    {
        return ['date' => 'date', 'views' => 'integer'];
    }
}
