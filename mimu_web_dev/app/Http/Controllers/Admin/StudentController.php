<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentController extends Controller
{
    //
    public function index(): View
    {
        // Por ahora vacíos; luego vendrán de la base de datos.
        return view('admin.students.index', [
            'students'     => collect(), // cada estudiante: name, last_name, age, group_name, allergies
            'groups'       => collect(), // cada grupo: id, name
            'maxBirthDate' => now()->toDateString(), // la base no acepta fechas futuras
        ]);
    }

    /** TEMPORAL: valida el formulario pero todavía no guarda nada. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'last_name'  => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'group_id'   => ['required'],
            'allergies'  => ['nullable', 'string', 'max:255'],
        ], [
            'required'              => 'Completa todos los campos.',
            'birth_date.date'       => 'Escribe una fecha de nacimiento válida.',
            'birth_date.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ]);

        // TODO: crear el estudiante y matricularlo en el grupo
        return redirect()->route('admin.students.index');
    }
}
