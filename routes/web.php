<?php

use App\Http\Controllers\Admin\CardPriceController;
use App\Http\Controllers\Admin\ExpansionController;
use App\Http\Controllers\Admin\SystemErrorController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CardLoanController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CustomTokenController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\DeckImportController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProxyController;
use App\Http\Controllers\ReprintController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\WishlistController;
use App\Mail\AdminScanReportEmail;
use App\Mail\NewCardsEmail;
use App\Models\SystemError;
use Illuminate\Support\Facades\Route;

// Il catalogo è la pagina iniziale; /dashboard resta solo per i vecchi segnalibri.
Route::redirect('/', '/carte');
Route::redirect('/dashboard', '/carte');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/wishlist', [ProfileController::class, 'updateWishlist'])->name('profile.wishlist');
});

require __DIR__.'/auth.php';

Route::middleware(['auth', 'verified', 'permission:users.manage'])
    ->prefix('admin')
    ->name('admin.')
    ->controller(UserManagementController::class)
    ->group(function () {
        Route::get('/utenti', 'index')->name('users.index');
        Route::get('/utenti/crea', 'create')->name('users.create');
        Route::post('/utenti', 'store')->name('users.store');
        Route::get('/utenti/{user}/modifica', 'edit')->name('users.edit');
        Route::put('/utenti/{user}', 'update')->name('users.update'); // ruoli e permessi
        Route::patch('/utenti/{user}/dati', 'updateDetails')->name('users.details');
        Route::post('/utenti/{user}/password', 'sendPasswordReset')->middleware('throttle:6,1')->name('users.password-reset');
        Route::post('/utenti/{user}/verifica', 'sendVerification')->middleware('throttle:6,1')->name('users.verification.send');
        Route::patch('/utenti/{user}/verifica', 'markVerified')->name('users.verification.mark');
        Route::delete('/utenti/{user}', 'destroy')->name('users.destroy');
    });

Route::middleware(['auth', 'verified', 'permission:system.manage-errors'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/errori', [SystemErrorController::class, 'index'])->name('errors.index');
        Route::get('/errori/{systemError}', [SystemErrorController::class, 'show'])->name('errors.show');
        Route::patch('/errori/bulk', [SystemErrorController::class, 'bulkUpdate'])->name('errors.bulk-update');
        Route::patch('/errori/{systemError}', [SystemErrorController::class, 'update'])->name('errors.update');
    });

Route::middleware(['auth', 'verified', 'permission:mails.test'])->get('/render-mail/{type}', function (string $type) {
    $errors = collect();
    $errors->push(
        (new SystemError)->forceFill([
            'id' => 1,
            'message' => 'Errore di test',
            'context' => ['error_message' => 'Errore di test'],
        ])
    );

    return match ($type) {
        'new-cards' => new NewCardsEmail(collect()),
        'admin-scan-report' => new AdminScanReportEmail($errors),
        default => null,
    };
});

Route::middleware(['auth', 'verified', 'permission:expansions.manage'])
    ->prefix('admin')
    ->name('admin.')
    ->controller(ExpansionController::class)
    ->group(function () {
        Route::get('/espansioni', 'index')->name('expansions.index');
        Route::put('/espansioni/{expansion}', 'update')->name('expansions.update');
    });

Route::middleware(['auth', 'verified', 'permission:cards.manage'])
    ->prefix('admin/prezzi')
    ->name('admin.prices.')
    ->controller(CardPriceController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/aggiorna', 'refresh')->name('refresh');
        Route::put('/espansioni/{expansionId}', 'updateExpansion')->whereNumber('expansionId')->name('expansion');
        Route::put('/{price}', 'update')->whereNumber('price')->name('update');
    });

Route::get('/carte', [CardController::class, 'index'])->name('cards.index');
// Pagine legali (piano 44), pubbliche: le linka il footer
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/cookie', [LegalController::class, 'cookie'])->name('legal.cookie');
Route::get('/note-legali', [LegalController::class, 'notes'])->name('legal.notes');

Route::get('/carte/{expansion}/{number}', [CardController::class, 'show'])->name('cards.show');
Route::get('/nuove-uscite', [CardController::class, 'newReleases'])->name('cards.new-releases');
Route::get('/ristampe', [ReprintController::class, 'index'])->name('reprints.index');

Route::prefix('/mazzi')->group(function () {
    // Creazione e lista mazzi
    Route::get('/', [DeckController::class, 'index'])->name('decks.index'); // pubblica: mazzi pubblici + propri se loggato
    Route::get('/confronto', [DeckController::class, 'compare'])->name('decks.compare'); // pubblica: due mazzi (o due versioni) affiancati, `?a=ID&b=ID`
    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/crea', [DeckController::class, 'create'])->name('decks.create');
        Route::post('/', [DeckController::class, 'store'])->name('decks.store');
        Route::get('/importa', [DeckImportController::class, 'create'])->name('decks.import');
        Route::post('/importa', [DeckImportController::class, 'store'])->name('decks.import.store');
        Route::post('/copia/{username}/{deckname}/{version?}', [DeckController::class, 'copy'])
            ->whereNumber('version')->name('decks.copy');
    });
});

// Modifica mazzo e azioni di deck-building (solo proprietario)
Route::middleware(['auth', 'verified'])->prefix('mazzo/modifica/{username}/{deckname}')->group(function () {
    Route::get('/', [DeckController::class, 'edit'])->name('decks.edit');
    Route::patch('/', [DeckController::class, 'update'])->name('decks.update'); // nome, formato, visibilità
    Route::delete('/', [DeckController::class, 'destroy'])->name('decks.destroy'); // tutte le versioni
    Route::put('/carte', [DeckController::class, 'syncCards'])->name('decks.sync-cards'); // Flusso principale batch: aggiunge, aggiorna e rimuove in un'unica operazione
    Route::post('/carte', [DeckController::class, 'addCard'])->name('decks.add-card'); // Singola aggiunta (fallback)
    Route::delete('/carte/{card}', [DeckController::class, 'removeCard'])->name('decks.remove-card'); // Singola rimozione (fallback)
    Route::patch('/assembla', [DeckController::class, 'toggleAssembled'])->name('decks.toggle-assembled');
    Route::post('/versione', [DeckController::class, 'createVersion'])->name('decks.create-version');
    Route::post('/aggiorna', [DeckController::class, 'refresh'])->middleware('throttle:10,1')->name('decks.refresh'); // mazzi importati da link
    Route::get('/cerca-carte', [DeckController::class, 'searchCards'])->middleware('throttle:60,1')->name('decks.search-cards');
});

// Visualizzazione mazzo (pubblica se is_public, oppure proprietario).
// Registrata DOPO il gruppo `mazzo/modifica/...` e con `{version?}` numerico: così `/mazzo/modifica/alice/2` (mazzo "2" di alice) non viene scambiato per il mazzo "alice" dell'utente "modifica".
Route::get('/mazzo/{username}/{deckname}/versioni', [DeckController::class, 'versions'])->name('decks.versions');
Route::get('/mazzo/{username}/{deckname}/esporta/{format}/{version?}', [DeckController::class, 'export'])
    ->whereIn('format', ['txt', 'json'])->whereNumber('version')->name('decks.export');
Route::get('/mazzo/{username}/{deckname}/statistiche/{version?}', [DeckController::class, 'statistics'])->whereNumber('version')->name('decks.statistics');
Route::get('/mazzo/{username}/{deckname}/pescate/{version?}', [DeckController::class, 'draws'])->whereNumber('version')->name('decks.draws');
Route::get('/mazzo/{username}/{deckname}/{version?}', [DeckController::class, 'show'])->whereNumber('version')->name('decks.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/collezione', [CollectionController::class, 'index'])->name('collection.index');
    Route::patch('/collezione', [CollectionController::class, 'update'])->name('collection.update');
    Route::post('/collezione/aggiungi', [CollectionController::class, 'add'])->name('collection.add');
    Route::patch('/proxy', [ProxyController::class, 'adjust'])->name('proxy.adjust');
    Route::get('/token', [CustomTokenController::class, 'index'])->name('tokens.index');
    Route::post('/token', [CustomTokenController::class, 'store'])->middleware('throttle:20,1')->name('tokens.store');
    Route::delete('/token/{token}', [CustomTokenController::class, 'destroy'])->name('tokens.destroy');
    Route::get('/collezione/set', [CollectionController::class, 'sets'])->name('collection.sets');
    Route::get('/collezione/valore', [CollectionController::class, 'value'])->name('collection.value');
    Route::get('/desideri', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::patch('/desideri', [WishlistController::class, 'adjust'])->name('wishlist.adjust');
    Route::post('/desideri/mazzo', [WishlistController::class, 'fromDeck'])->name('wishlist.from-deck');
    Route::post('/desideri/completa', [WishlistController::class, 'fill'])->name('wishlist.fill');
    Route::post('/prestiti', [CardLoanController::class, 'store'])->name('loans.store');
    Route::delete('/prestiti/{loan}', [CardLoanController::class, 'destroy'])->name('loans.destroy');
    Route::delete('/prestiti', [CardLoanController::class, 'destroyFromLender'])->name('loans.destroy-lender');
    Route::get('/mazzo/{username}/{deckname}/delta/{version?}', [DeckController::class, 'gap'])
        ->whereNumber('version')->name('decks.gap');
});

Route::post('/telegram/webhook', [TelegramController::class, 'handle'])->name('telegram.webhook');

// Indirizzo inesistente: passa comunque dal gruppo web, così la pagina 404 sa chi è collegato (piano 47). Deve restare in fondo.
Route::fallback(fn () => abort(404));
