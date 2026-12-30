<x-legal-page title="Privacy policy" description="Come {{ config('app.name') }} tratta i dati personali degli utenti (GDPR).">
    <p>Questa informativa spiega, ai sensi degli artt. 13 e 14 del Regolamento (UE) 2016/679 (GDPR), come {{ config('app.name') }} tratta i dati personali di chi usa il sito.</p>

    <h3>Titolare del trattamento</h3>
    <p>
        {{ config('legal.controller') }}, progetto personale di consultazione di carte e costruzione di mazzi.
        @if (filled(config('legal.contact_email')))
            Per esercitare i tuoi diritti scrivi a <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>.
        @else
            <strong>Contatto del titolare: non ancora impostato.</strong>
        @endif
    </p>

    <h3>Quali dati trattiamo</h3>
    <ul>
        <li><strong>Chi guarda il sito senza registrarsi:</strong> nessun dato personale richiesto. Come ogni server web, il nostro registra tecnicamente l'indirizzo IP, la data e l'ora e la pagina richiesta (log di accesso e di errore).</li>
        <li><strong>Chi si registra:</strong> nome (o nome utente), indirizzo email e password (conservata solo in forma cifrata, mai in chiaro).</li>
        <li><strong>Contenuti inseriti dall'utente:</strong> mazzi, collezione, lista desideri, prestiti, proxy e immagini dei token che carichi, con le preferenze del profilo (per esempio gli avvisi sulle nuove carte).</li>
        <li><strong>Cookie tecnici</strong> di sessione e di sicurezza: vedi la <a href="{{ route('legal.cookie') }}">Cookie policy</a>.</li>
    </ul>

    <h3>Perché li trattiamo e su quale base</h3>
    <ul>
        <li>Creare e gestire l'account e fornire le funzioni del sito (mazzi, collezione, desideri): esecuzione del servizio richiesto (art. 6.1.b GDPR).</li>
        <li>Inviarti le email di servizio (verifica dell'indirizzo, reimpostazione della password, avvisi che hai attivato): esecuzione del servizio (art. 6.1.b).</li>
        <li>Sicurezza e funzionamento del sito, prevenzione di abusi (log tecnici): legittimo interesse del titolare (art. 6.1.f).</li>
    </ul>
    <p>Non usiamo i tuoi dati per pubblicità, profilazione o vendita a terzi e non c'è nessun sistema di analisi del traffico.</p>

    <h3>A chi li comunichiamo</h3>
    <p>I dati non sono ceduti a terzi. Sono trattati dai fornitori tecnici di cui il sito si serve per funzionare: il servizio di hosting (server cloud) e il servizio con cui inviamo le email. Questi fornitori trattano i dati solo per conto del titolare. Il sito non carica font, script o immagini da domini esterni: il tuo browser dialoga soltanto con il nostro server.</p>

    <h3>Per quanto tempo</h3>
    <p>I dati dell'account e i tuoi contenuti restano finché mantieni l'account; se lo cancelli vengono eliminati. I log tecnici sono conservati per il tempo strettamente necessario alla sicurezza e poi cancellati.</p>

    <h3>I tuoi diritti</h3>
    <p>Puoi chiedere in ogni momento l'accesso ai tuoi dati, la rettifica, la cancellazione, la limitazione, l'opposizione al trattamento e la portabilità (artt. 15-22 GDPR). Puoi inoltre modificare i dati del profilo o cancellare l'account direttamente dalle impostazioni del profilo. Se ritieni che il trattamento violi la normativa puoi presentare reclamo al Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">garanteprivacy.it</a>).</p>

    <h3>Conferimento dei dati</h3>
    <p>Per usare il catalogo non serve fornire dati. Per registrarsi sono necessari nome, email e password: senza di essi non è possibile creare l'account.</p>

    <h3>Modifiche</h3>
    <p>Questa informativa può essere aggiornata: la data di ultimo aggiornamento è indicata in alto.</p>
</x-legal-page>
