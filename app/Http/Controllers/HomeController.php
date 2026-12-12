<?php

namespace App\Http\Controllers;

use App\Support\AdminContact;
use App\Support\OfficeInfo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            ...OfficeInfo::resolve(),
            'adminContact' => AdminContact::resolve(),
        ]);
    }
}
