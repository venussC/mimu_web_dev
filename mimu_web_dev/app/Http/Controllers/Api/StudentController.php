<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(
        Request $request,
        StudentAccessService $access
    ) {

        $students = $access->students(
            $request->user()
        );

        return response()->json([

            'success' => true,

            'total' => $students->count(),

            'students' => $students,

        ]);
    }

    public function show(
        Request $request,
        string $student,
        StudentAccessService $access
    ) {

        $record = $access->find(
            $request->user(),
            $student
        );

        return response()->json([

            'success' => true,

            'student' => $access->studentData(
                $record
            ),

        ]);
    }
}
