<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('pages.home', ['pageTitle' => null]);
    }

    public function areas(): View
    {
        return view('pages.areas', ['pageTitle' => 'Áreas comuns']);
    }

    public function notices(): View
    {
        return view('pages.notices', ['pageTitle' => 'Avisos']);
    }

    public function documents(): View
    {
        return view('pages.documents', ['pageTitle' => 'Documentos']);
    }

    public function contact(): View
    {
        return view('pages.contact', ['pageTitle' => 'Contato']);
    }
}
