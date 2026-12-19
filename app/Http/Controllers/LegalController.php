<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Pagine legali pubbliche (piano 44): privacy policy (GDPR), cookie policy e note legali.
 * I testi stanno nelle viste in resources/views/legal/; titolare, contatto e data vengono da config/legal.php.
 */
class LegalController extends Controller
{
    public function privacy(): View
    {
        return view('legal.privacy');
    }

    public function cookie(): View
    {
        return view('legal.cookie');
    }

    public function notes(): View
    {
        return view('legal.notes');
    }
}
