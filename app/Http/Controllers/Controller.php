<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/** Induk semua controller: menyediakan authorize() dan validate(). */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
