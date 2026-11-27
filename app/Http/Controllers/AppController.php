<?php

namespace App\Http\Controllers;

use App\Support\CdData;
use Illuminate\View\View;

class AppController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.app.dashboard', ['pageTitle' => 'Visão geral']);
    }

    public function units(): View
    {
        return view('pages.app.units', ['pageTitle' => 'Unidades']);
    }

    public function unit(string $id): View
    {
        $unit = collect(CdData::units())->firstWhere('id', (int) $id);

        return view('pages.app.unit', [
            'pageTitle' => $unit ? $unit['code'] : 'Unidade não encontrada',
            'unitId' => (int) $id,
        ]);
    }

    public function dues(): View
    {
        return view('pages.app.dues', ['pageTitle' => 'Cotas']);
    }

    public function bookings(): View
    {
        return view('pages.app.bookings', ['pageTitle' => 'Reservas']);
    }

    public function assemblies(): View
    {
        return view('pages.app.assemblies', ['pageTitle' => 'Assembleias']);
    }

    public function tickets(): View
    {
        return view('pages.app.tickets', ['pageTitle' => 'Ocorrências']);
    }

    public function ledger(): View
    {
        return view('pages.app.ledger', ['pageTitle' => 'Prestação de contas']);
    }

    public function settings(): View
    {
        return view('pages.app.settings', ['pageTitle' => 'Configurações']);
    }
}
