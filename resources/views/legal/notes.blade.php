<x-legal-page title="Note legali" description="{{ config('app.name') }} è un sito fan made, non affiliato agli autori del gioco.">
    <h3>Sito fan made</h3>
    <p>{{ config('app.name') }} è un progetto di appassionati, gratuito e senza scopo di lucro, dedicato al gioco di carte <em>Star Wars: Unlimited</em>. <strong>Non è affiliato, approvato, sponsorizzato né in alcun modo collegato</strong> a Fantasy Flight Games, Atomic Mass Games, Lucasfilm, The Walt Disney Company o agli autori e agli editori del gioco.</p>

    <h3>Marchi e contenuti</h3>
    <p>Star Wars, Star Wars: Unlimited, i nomi, i personaggi, le immagini e i testi delle carte sono marchi e opere dei rispettivi proprietari e sono qui riportati a solo scopo informativo, per consultare le carte e costruire mazzi. Tutti i diritti restano ai legittimi titolari. Se sei un titolare di diritti e vuoi segnalare un contenuto, scrivi al contatto indicato nella <a href="{{ route('legal.privacy') }}">Privacy policy</a>: lo valuteremo e, se necessario, lo rimuoveremo.</p>

    <h3>Nessuna garanzia</h3>
    <p>Le informazioni sulle carte sono tratte dal database ufficiale e possono contenere errori o essere superate: fa fede il regolamento ufficiale del gioco. Il sito è offerto "così com'è", senza garanzie di disponibilità o di correttezza dei dati, e il titolare non risponde di danni derivanti dal suo uso.</p>

    <h3>Dati personali e cookie</h3>
    <p>Trovi tutto nella <a href="{{ route('legal.privacy') }}">Privacy policy</a> e nella <a href="{{ route('legal.cookie') }}">Cookie policy</a>.</p>
</x-legal-page>
