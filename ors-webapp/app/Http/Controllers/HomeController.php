<?php

namespace App\Http\Controllers;

use App\Models\HomeAnnouncement;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', ['announcement' => HomeAnnouncement::current()]);
    }
}
