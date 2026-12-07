<?php

namespace App\Http\Controllers;

use App\Models\Sector;

/** Sector page: the sector's data and the departments linked to it. */
class SectorController extends Controller
{
    public function show(Sector $sector)
    {
        return view('sectors.show', ['sector' => $sector->load('departments')]);
    }
}
