<x-legal-page title="Cookie policy" description="I cookie usati da {{ config('app.name') }}: solo tecnici.">
    <p>{{ config('app.name') }} usa <strong>soltanto cookie tecnici</strong>, necessari al funzionamento del sito. Non usa cookie di profilazione, di pubblicità o di analisi del traffico, né cookie di terze parti. Per questo non compare un banner per il consenso: per i cookie tecnici non è richiesto (art. 122 del Codice privacy e linee guida del Garante).</p>

    <h3>Cookie utilizzati</h3>
    <ul>
        <li><strong>Cookie di sessione:</strong> mantiene l'accesso alla tua area (se hai fatto il login) e ricorda i messaggi tra una pagina e l'altra. Dura il tempo della sessione.</li>
        <li><strong>XSRF-TOKEN:</strong> protegge i moduli da richieste contraffatte (CSRF). Dura il tempo della sessione.</li>
        <li><strong>Cookie "ricordami":</strong> si crea solo se spunti l'opzione al login e mantiene l'accesso sul tuo dispositivo per un tempo prolungato, finché non esci.</li>
    </ul>

    <h3>Altri dati nel browser</h3>
    <p>Il tema chiaro o scuro segue le impostazioni del tuo dispositivo e non viene salvato. Font e script sono serviti dal nostro stesso server.</p>

    <h3>Come gestirli</h3>
    <p>Puoi cancellare o bloccare i cookie dalle impostazioni del browser; bloccando quelli tecnici, però, l'accesso e le funzioni riservate agli utenti registrati non funzioneranno. Per sapere come vengono trattati i dati personali leggi la <a href="{{ route('legal.privacy') }}">Privacy policy</a>.</p>
</x-legal-page>
