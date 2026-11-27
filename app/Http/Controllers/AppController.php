<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AppController extends Controller
{
    public function overview(): View
    {
        return view('pages.app.overview', ['pageTitle' => 'Visão geral']);
    }

    public function funnel(): View
    {
        return view('pages.app.funnel', ['pageTitle' => 'Funil']);
    }

    public function cohorts(): View
    {
        return view('pages.app.cohorts', ['pageTitle' => 'Coortes']);
    }

    public function events(): View
    {
        return view('pages.app.events', ['pageTitle' => 'Eventos']);
    }

    public function segments(): View
    {
        return view('pages.app.segments', ['pageTitle' => 'Segmentos']);
    }

    public function reports(): View
    {
        return view('pages.app.reports', ['pageTitle' => 'Relatórios']);
    }

    public function alerts(): View
    {
        return view('pages.app.alerts', ['pageTitle' => 'Alertas']);
    }

    public function settings(): View
    {
        return view('pages.app.settings', ['pageTitle' => 'Configurações']);
    }
}
