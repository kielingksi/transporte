<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

class TelecomController extends Controller
{
    public function cadastro()
    {
        return view('telecom.cadastro');
    }
}