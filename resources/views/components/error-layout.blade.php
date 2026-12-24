{{-- Layout per gli errori del server (piano 47): niente menu, sessione o database, che potrebbero essere la causa dell'errore. --}}
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.meta')
    @include('layouts.favicons')
    <script>
        document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);
    </script>
    @vite(['resources/css/app.css'])
</head>

<body class="font-sans text-gray-900 dark:text-gray-100 antialiased">
    <div class="flex min-h-screen flex-col bg-gray-100 dark:bg-gray-900">
        <header class="border-b border-gray-100 bg-white px-4 py-4 text-center dark:border-gray-700 dark:bg-gray-800">
            <a href="{{ url('/') }}" class="text-xl font-bold">{{ config('app.name') }}</a>
        </header>
        <main class="flex-1">
            {{ $slot }}
        </main>
        <x-site-footer />
    </div>
</body>

</html>
