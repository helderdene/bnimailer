<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class LogoController extends Controller
{
    public function show()
    {
        $path = public_path('bni.png');

        if (!file_exists($path)) {
            abort(404);
        }

        $file = file_get_contents($path);
        $type = 'image/png';

        return response($file, 200)->header('Content-Type', $type);
    }
}