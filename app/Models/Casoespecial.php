<?php

namespace App\Models;

use App\Models\Platform\Advogado;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Casoespecial extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = "mysql";
    protected $table="caso_especial";
    protected $dates = ['deleted_at'];
    protected $fillable = [
        'hash',
        'observacao',
        'user_id',
        'registo_entrada_id',
        'inscricao_id',
        'advogado_id',
        'tipo_caso',
        'estado'
    ];

    public function getuser(){
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getadvogado(){
        return $this->belongsTo(Advogado::class, 'advogado_id', 'id');
    }

    public function getregisto(){
        return $this->belongsTo(Registoentrada::class, 'registo_entrada_id', 'id');
    }

    public function getinscricao(){
        return $this->belongsTo(Inscricaoadvogado::class, 'inscricao_id', 'id');
    }

}
