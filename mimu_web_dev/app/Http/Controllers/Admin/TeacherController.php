<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class TeacherController extends Controller
{
    //
    public function index(): View
    {
        // Por ahora vacíos; luego vendrán de la base de datos.
        return view('admin.teachers.index', [
            'teachers' => collect(), // cada docente: name, last_name, email, group_name
            'groups'   => collect(), // cada grupo: id, name
        ]);
    }

    /** TEMPORAL: valida el formulario pero todavía no guarda nada. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email'],
            'group_id'  => ['required'],
        ], [
            'required' => 'Completa todos los campos.',
            'email'    => 'Escribe un correo válido.',
        ]);

        // TODO: crear usuario, credencial temporal, rol, membresía y asignación al grupo
        return redirect()->route('admin.teachers.index');
    }
}
