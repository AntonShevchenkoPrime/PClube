<?php

namespace App\Http\Controllers;

use App\Services\HallSelection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallsController extends Controller
{
    public function __invoke(Request $request, HallSelection $selection): View
    {
        return view('halls', $selection->data($request));
    }
}
