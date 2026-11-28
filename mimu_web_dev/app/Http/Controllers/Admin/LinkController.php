<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LinkController extends Controller
{
    //
    public function index(): View
    {
        // Por ahora vacíos; luego vendrán de la base de datos.
        return view('admin.links.index', [
            'unlinkedStudents'  => collect(), // cada estudiante: id, name, last_name
            'unlinkedGuardians' => collect(), // cada tutor: id, name, last_name
            'links'             => collect(), // cada vínculo: id, student_name, guardian_name
        ]);
    }

    /** TEMPORAL: valida la selección pero todavía no guarda nada. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'student_id'  => ['required'],
            'guardian_id' => ['required'],
        ], [
            'required' => 'Selecciona un estudiante y un padre/tutor.',
        ]);

        // TODO: crear el registro en student_guardians
        return redirect()->route('admin.links.index');
    }

    /** TEMPORAL: todavía no elimina nada. */
    public function destroy(string $link): RedirectResponse
    {
        // TODO: eliminar o desactivar el vínculo en student_guardians
        return redirect()->route('admin.links.index');
    }
}
