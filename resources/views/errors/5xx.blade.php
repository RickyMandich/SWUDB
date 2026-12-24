<x-error-layout title="Errore del server">
    <x-error-page :code="$exception->getStatusCode()" title="Errore del server"
        message="Qualcosa è andato storto da parte nostra. Riprova tra poco." />
</x-error-layout>
