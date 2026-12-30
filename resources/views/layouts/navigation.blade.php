<nav x-data="{ open: false }" class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('cards.index') }}">
                        <x-application-logo
                            class="inline-block h-16 w-auto fill-current text-gray-800 dark:text-gray-200" />
                        <h1 class="inline-block text-xl font-bold">{{ config('app.name') }}</h1>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-4 md:-my-px md:ms-4 md:flex lg:space-x-8 lg:ms-10">
                    <x-nav-link :href="route('cards.index')" :active="request()->routeIs('cards.index')">
                        {{ __('Carte') }}
                    </x-nav-link>
                    <x-nav-link :href="route('decks.index')" :active="request()->routeIs('decks.*')">
                        {{ __('Mazzi') }}
                    </x-nav-link>
                    @auth
                        <x-nav-link :href="route('collection.index')" :active="request()->routeIs('collection.*')">
                            {{ __('Collezione') }}
                        </x-nav-link>
                        <x-nav-link :href="route('wishlist.index')" :active="request()->routeIs('wishlist.*')">
                            {{ __('Desideri') }}
                        </x-nav-link>
                    @endauth
                    <x-nav-link :href="route('reprints.index')" :active="request()->routeIs('reprints.*')">
                        {{ __('Ristampe') }}
                    </x-nav-link>
                    <x-nav-link :href="route('cards.new-releases')" :active="request()->routeIs('cards.new-releases')">
                        {{ __('Ultime uscite') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            @if (Auth::check())
                <div class="hidden md:flex md:items-center md:ms-6">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button
                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-hidden transition ease-in-out duration-150">
                                <div>{{ Auth::user()->name }}</div>

                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('tokens.index')">
                                {{ __('I miei token') }}
                            </x-dropdown-link>

                            <!-- Amministrazione: nel menu a tendina per non allargare la barra -->
                            @can('users.manage')
                                <x-dropdown-link :href="route('admin.users.index')">
                                    {{ __('Gestione utenti') }}
                                </x-dropdown-link>
                            @endcan
                            @can('system.manage-errors')
                                <x-dropdown-link :href="route('admin.errors.index')">
                                    {{ __('Gestione errori') }}
                                </x-dropdown-link>
                            @endcan
                            @can('cards.manage')
                                <x-dropdown-link :href="route('admin.prices.index')">
                                    {{ __('Gestione prezzi') }}
                                </x-dropdown-link>
                            @endcan
                            @can('expansions.manage')
                                <x-dropdown-link :href="route('admin.expansions.index')">
                                    {{ __('Gestione espansioni') }}
                                </x-dropdown-link>
                            @endcan

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>



                            <!-- Log viewer -->
                            @can('log.viewer')
                                <x-dropdown-link :href="route('log-viewer.index')">
                                    {{ __('Log viewer') }}
                                </x-dropdown-link>
                            @endcan
                        </x-slot>

                    </x-dropdown>
                </div>
            @else
                <div class="hidden md:flex md:items-center md:ms-6">
                    <x-nav-link :href="route('login')">
                        {{ __('Login') }}
                    </x-nav-link>
                    <x-nav-link :href="route('register')">
                        {{ __('Register') }}
                    </x-nav-link>
                </div>
            @endif

            <!-- Hamburger -->
            <div class="-me-2 flex items-center md:hidden">
                <button @click="open = ! open"
                    class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-hidden focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{ 'block': open, 'hidden': !open }" class="hidden md:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('cards.index')" :active="request()->routeIs('cards.index')">
                {{ __('Carte') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('decks.index')" :active="request()->routeIs('decks.*')">
                {{ __('Mazzi') }}
            </x-responsive-nav-link>
            @auth
                <x-responsive-nav-link :href="route('collection.index')" :active="request()->routeIs('collection.*')">
                    {{ __('Collezione') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('wishlist.index')" :active="request()->routeIs('wishlist.*')">
                    {{ __('Desideri') }}
                </x-responsive-nav-link>
            @endauth
            @can('users.manage')
                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                    {{ __('Gestione utenti') }}
                </x-responsive-nav-link>
            @endcan
            @can('system.manage-errors')
                <x-responsive-nav-link :href="route('admin.errors.index')" :active="request()->routeIs('admin.errors.*')">
                    {{ __('Gestione errori') }}
                </x-responsive-nav-link>
            @endcan
            @can('cards.manage')
                <x-responsive-nav-link :href="route('admin.prices.index')" :active="request()->routeIs('admin.prices.*')">
                    {{ __('Gestione prezzi') }}
                </x-responsive-nav-link>
            @endcan
            @can('expansions.manage')
                <x-responsive-nav-link :href="route('admin.expansions.index')" :active="request()->routeIs('admin.expansions.*')">
                    {{ __('Gestione espansioni') }}
                </x-responsive-nav-link>
            @endcan
            <x-responsive-nav-link :href="route('reprints.index')" :active="request()->routeIs('reprints.*')">
                {{ __('Ristampe') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('cards.new-releases')" :active="request()->routeIs('cards.new-releases')">
                {{ __('Ultime uscite') }}
            </x-responsive-nav-link>
            <!-- Log viewer -->
            @can('log.viewer')
                <x-responsive-nav-link :href="route('log-viewer.index')">
                    {{ __('Log viewer') }}
                </x-responsive-nav-link>
            @endcan
        </div>

        @if (Auth::check())
            <!-- Responsive Settings Options -->
            <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
                <div class="px-4">
                    <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('tokens.index')" :active="request()->routeIs('tokens.*')">
                        {{ __('I miei token') }}
                    </x-responsive-nav-link>

                    <!-- Authentication -->
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link :href="route('login')">
                    {{ __('Login') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('register')">
                    {{ __('Register') }}
                </x-responsive-nav-link>
            </div>
        @endif
    </div>
</nav>
