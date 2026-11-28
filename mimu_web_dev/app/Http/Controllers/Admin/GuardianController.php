<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GuardianController extends Controller
{
    //
    public function index(): View
    {
        // Por ahora vacío; luego vendrá de la base de datos.
        return view('admin.guardians.index', [
            'guardians' => collect(), // cada tutor: name, last_name, email, student_names (texto o null)
        ]);
    }

    /** TEMPORAL: valida el formulario pero todavía no guarda nada. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email'],
        ], [
            'required' => 'Completa todos los campos.',
            'email'    => 'Escribe un correo válido.',
        ]);

        // TODO: crear usuario, credencial temporal, rol y membresía
        return redirect()->route('admin.guardians.index');
    }
}
