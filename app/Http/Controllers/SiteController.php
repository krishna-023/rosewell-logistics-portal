<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SiteController extends Controller
{
    public function page(string $page = 'home'): View
    {
        abort_unless(in_array($page, ['home', 'services', 'about', 'quote', 'contact'], true), 404);
        return view('site.'.$page, ['page' => $page]);
    }
}
