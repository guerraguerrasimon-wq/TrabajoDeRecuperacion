<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Aprendiz;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $stats = Aprendiz::stats();
        $programas = Aprendiz::porPrograma();
        $maxPrograma = 1;

        foreach ($programas as $programa) {
            $maxPrograma = max($maxPrograma, $programa['total']);
        }

        $this->render('dashboard.index', [
            'title' => 'Dashboard',
            'subtitle' => 'Resumen general del sistema de aprendices',
            'active' => 'dashboard',
            'stats' => $stats,
            'recent' => Aprendiz::latest(6),
            'programas' => $programas,
            'maxPrograma' => $maxPrograma,
            'apiKeyConfigured' => (string) config('api.key', '') !== '',
        ]);
    }
}
