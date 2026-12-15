<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * @param  string|null  $title  Page title: shown in the tab as "Page · Site name" / Titolo della pagina, nel tab come "Pagina · Nome sito"
     * @param  string|null  $description  Short text for search engines and link previews / Testo breve per i motori di ricerca e le anteprime dei link
     * @param  string|null  $image  Image for link previews (path or URL) / Immagine per le anteprime dei link (percorso o URL)
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
    ) {}

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
