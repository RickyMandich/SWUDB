<x-app-layout title="Richiesta non valida">
    <x-error-page :code="$exception->getStatusCode()" title="Richiesta non valida"
        message="Non è stato possibile completare la richiesta." />
</x-app-layout>
