<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
class HomeController extends Controller

{
    //
      public function index(): View
    {
        // por ahora vacios, por la db
        return view('admin.home', [
            'adminName'         => null,
            'studentsCount'     => 0,
            'teachersCount'     => 0,
            'guardiansCount'    => 0,
            'pendingLinksCount' => 0,
            'accounts'          => collect(), // cada cuenta: name, type, email, temporary_password
        ]);
    }
}
