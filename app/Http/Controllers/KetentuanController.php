<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class KetentuanController extends Controller
{
    public function show(): View
    {
        return view('ketentuan.show', [
            'versi' => config('ketentuan.versi'),
            'dokumen' => config('ketentuan.dokumen'),
        ]);
    }
}
