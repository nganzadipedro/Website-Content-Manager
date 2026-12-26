<?php

namespace App\Http\Livewire\Areatecnica;

use App\Models\Casoespecial;
use Livewire\Component;

class Listarcasosespeciais extends Component
{

    public $lista = array();
    public function render()
    {
        $this->lista = Casoespecial::orderBy('id', 'desc')->get();
        return view('dashboard.areatecnica.casos-especiais')->extends('layouts-new.app')->section('content');
    }
}
