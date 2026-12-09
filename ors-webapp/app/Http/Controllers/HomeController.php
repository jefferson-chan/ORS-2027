<?php

namespace App\Http\Controllers;

use App\Models\OrsRecord;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'offices' => OrsRecord::query()
                ->whereNotNull('office')
                ->where('office', '<>', '')
                ->distinct()
                ->orderBy('office')
                ->pluck('office'),
            'rcCodes' => OrsRecord::query()
                ->whereNotNull('rc_code')
                ->where('rc_code', '<>', '')
                ->distinct()
                ->orderBy('rc_code')
                ->pluck('rc_code'),
            'papCodes' => OrsRecord::query()
                ->whereNotNull('pap')
                ->where('pap', '<>', '')
                ->distinct()
                ->orderBy('pap')
                ->pluck('pap'),
            'objectCodes' => OrsRecord::query()
                ->whereNotNull('object_code')
                ->where('object_code', '<>', '')
                ->distinct()
                ->orderBy('object_code')
                ->pluck('object_code'),
        ]);
    }
}
