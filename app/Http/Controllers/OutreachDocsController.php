<?php

namespace App\Http\Controllers;

class OutreachDocsController extends Controller
{
    public function __invoke()
    {
        return view('outreach.docs.index');
    }
}
