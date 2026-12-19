<?php

use App\Jobs\ImportCardsFromSwuApiJob;
use App\Mail\AdminScanReportEmail;
use App\Mail\NewCardsEmail;
use App\Models\Card;
use App\Models\Expansion;
use App\Models\SystemError;
use App\Models\User;
use App\Services\CardImageDownloader;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Spatie\Permission\Models\Role;

// Le stampe vengono da tests/Fixtures/swu-new-api.json (documenti veri della nuova API, vedi SwuCardMapperTest):
// 0 leader SOR · 1 base IBH · 2 unità IC27 · 3 variante hyperspace (GG) · 4 variante weekly play (ASHWP) · 5 variante senza legacyUid (G26).
// swuDoc() parte da una di queste e sovrascrive solo i campi che cambiano.

const SWU_URL = 'back.starwarsunlimited.com/api/card-database/cards*';

function swuDoc(int $index, array $overrides = []): array
{
    static $docs = null;
    $docs ??= json_decode(file_get_contents(base_path('tests/Fixtures/swu-new-api.json')), true);

    return array_replace_recursive($docs[$index], $overrides);
}

/** Una stampa in più: id, legacyUid e numero propri, per riempire una pagina. */
function swuDocNumber(int $number, array $overrides = []): array
{
    return swuDoc(0, ['id' => sprintf('id%022d', $number), 'legacyUid' => sprintf('%010d', $number), 'cardNumber' => $number] + $overrides);
}

function swuGroup(array $docs, int $totalPages = 1, ?int $totalDocs = null): array
{
    return ['docs' => $docs, 'totalDocs' => $totalDocs ?? count($docs), 'limit' => 34, 'totalPages' => $totalPages, 'page' => 1];
}

/** Risposta dell'API: tre gruppi, la stessa `page` ma pagine totali indipendenti. */
function swuPayload(array $other = [], int $totalPages = 1, array $leaders = [], array $bases = [], int $leadersPages = 1, int $basesPages = 1): array
{
    return [
        'leaders' => swuGroup($leaders, $leadersPages),
        'bases' => swuGroup($bases, $basesPages),
        'other' => swuGroup($other, $totalPages),
    ];
}

/**
 * Simula l'API (filtro `all`: standard, ristampe e varianti nella stessa risposta) e risponde con un PNG finto a qualunque altro URL (immagini CDN).
 * Una categoria non indicata non ha stampe.
 */
function fakeSwuHttp(array $standard = [], array $variants = [], array $reprints = [], array $routes = []): void
{
    Storage::fake('public');
    Http::fake($routes + [
        // l'API vera accetta solo default e all: la risposta contiene tutte le stampe, è il job a dividerle per fase
        SWU_URL.'printingType%5D=all*' => Http::response(swuPayload(array_merge($standard, $reprints, $variants))),
        '*' => Http::response('fake-image', 200, ['Content-Type' => 'image/png']),
    ]);
}

function runScan(): void
{
    (new ImportCardsFromSwuApiJob)->handle(app(TelegramService::class), app(CardImageDownloader::class));
}

it('crea le carte nuove ricevute dall\'API', function () {
    fakeSwuHttp([swuDoc(0), swuDoc(2)]);
    User::factory()->create();
    Mail::fake();

    runScan();

    $card = Card::where('cid', '8560666697')->firstOrFail();
    expect(Card::count())->toBe(2)
        ->and($card->swu_id)->toBe('6abba27c5c798b153098e22e')
        ->and($card->id)->toBe('SOR1')
        ->and($card->expansion)->toBe('SOR')
        ->and($card->name)->toBe('Direttore Krennic')
        ->and($card->aspects()->count())->toBe(2)
        ->and($card->traits()->count())->toBe(2)
        ->and($card->front_art_path)->not->toBeNull()
        ->and(Expansion::where('expansion', 'IC27')->value('legal_date')->toDateString())->toBe('2026-11-20');
    Mail::assertQueued(NewCardsEmail::class);
});

it('unisce i tre gruppi dell\'API e dura quanto il più lungo', function () {
    fakeSwuHttp(routes: [
        SWU_URL.'printingType%5D=all*' => Http::sequence()
            ->push(swuPayload([swuDoc(2)], 1, [swuDoc(0)], [swuDoc(1)], leadersPages: 2))
            ->push(swuPayload([], 1, [swuDocNumber(7)], [], leadersPages: 2))
            ->push(swuPayload()), // passata delle varianti
    ]);
    Mail::fake();

    runScan();

    expect(Card::count())->toBe(4);
    expect(Http::recorded(fn ($request) => str_contains($request->url(), 'printingType%5D=all')))->toHaveCount(3); // 2 pagine di originali + 1 di varianti
});

it('percorre originali e varianti con filtro all, ordine fisso e limite di pagina', function () {
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();

    runScan();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'printingType%5D=all')
        && str_contains(urldecode($request->url()), 'sort=-set._order')
        && str_contains($request->url(), 'locale=it')
        && str_contains($request->url(), 'limit=34'));
    // una passata per le originali e una per le varianti: l'API non filtra per standard/reprint/variant (restituisce 0 carte)
    expect(Http::recorded(fn ($request) => str_contains($request->url(), 'card-database')))->toHaveCount(2);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'printingType%5D=standard'));
});

it('registra un SystemError su dati malformati invece di fermare lo scan', function () {
    fakeSwuHttp([['id' => 'abc' /* senza set né carta: forza l'eccezione */], swuDoc(0)]);
    Mail::fake();

    runScan();

    expect(SystemError::count())->toBe(1)
        ->and(Card::count())->toBe(1);
});

it('non manda la mail agli admin per una carta gia\' presente', function () {
    User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    makeCard(['cid' => '8560666697', 'number' => 1, 'name' => 'Direttore Krennic', 'type' => 'Leader']);
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();

    runScan();

    Mail::assertNotQueued(AdminScanReportEmail::class);
    expect(Card::count())->toBe(1);
});

it('abbina la carta già presente tramite il vecchio cardUid e le assegna il nuovo id, senza cambiarle espansione', function () {
    makeCard(['cid' => '8560666697', 'number' => 1, 'expansion' => 'SOR', 'name' => 'Vecchio nome']);
    fakeSwuHttp([swuDoc(0, ['set' => ['code' => 'SORPR']])]);
    Mail::fake();

    runScan();

    $card = Card::firstOrFail();
    expect(Card::count())->toBe(1)
        ->and($card->swu_id)->toBe('6abba27c5c798b153098e22e')
        ->and($card->expansion)->toBe('SOR')
        ->and($card->name)->toBe('Direttore Krennic');
});

it('tratta come stampa nuova un legacyUid già legato a un\'altra stampa', function () {
    makeCard(['cid' => '8560666697', 'number' => 5, 'swu_id' => 'altra-stampa-gia-salvata']);
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();

    runScan();

    expect(Card::count())->toBe(2)
        ->and(Card::where('swu_id', '6abba27c5c798b153098e22e')->value('cid'))->toBe(substr('6abba27c5c798b153098e22e', -10));
});

it('manda la mail agli admin quando una carta va in errore e il report si renderizza', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));
    fakeSwuHttp([['id' => 'abc']]);
    Mail::fake();

    runScan();

    Mail::assertQueued(AdminScanReportEmail::class, fn ($mail) => $mail->hasTo($admin->email)
        && $mail->errors->first() instanceof SystemError);
    expect((new AdminScanReportEmail(SystemError::all()))->render())->toContain('set mancante nel payload');
});

it('renderizza il report admin anche con errori senza chiave error nel contesto', function () {
    $error = SystemError::create([
        'source' => 'test',
        'message' => "Carta X gia' presente, dati aggiornati",
        'status' => SystemError::STATUS_IGNORED,
        'context' => ['card' => ['name' => 'X']],
    ]);

    $html = (new AdminScanReportEmail(collect([$error])))->render();

    expect($html)->toContain('Carta X');
});

it('riprende da una pagina con cards:scan --page', function () {
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();

    Artisan::call('cards:scan', ['--page' => 2]);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'page=2') && str_contains($request->url(), 'printingType%5D=all'));
    // la prima richiesta è la pagina 2 (la fase varianti, dopo, riparte dalla 1)
    expect(Http::recorded()->first()[0]->url())->toContain('page=2');
});

it('non avvia due scan insieme', function () {
    fakeSwuHttp();
    Cache::put(ImportCardsFromSwuApiJob::LOCK_KEY, 'un-altro-scan', now()->addHour());

    runScan();

    expect(Card::count())->toBe(0);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'card-database'));
});

it('lancia un errore se l\'API risponde con un 5xx invece di chiudere lo scan', function () {
    Sleep::fake();
    fakeSwuHttp(routes: [SWU_URL => Http::response('Bad Gateway', 502)]);
    Mail::fake();

    expect(fn () => runScan())->toThrow(RuntimeException::class, 'richiesta API fallita (502)');
});

it('failed() salva un SystemError con la pagina e libera il lock', function () {
    $job = new ImportCardsFromSwuApiJob(4);
    Cache::put(ImportCardsFromSwuApiJob::LOCK_KEY, $job->runId, now()->addHour());

    $job->failed(new RuntimeException('boom'));

    expect(SystemError::where('message', 'like', '%pagina 4%')->exists())->toBeTrue();
    expect(Cache::has(ImportCardsFromSwuApiJob::LOCK_KEY))->toBeFalse();
});

it('limita l\'elenco delle carte nella mail ma ne riporta il totale', function () {
    User::factory()->create();
    fakeSwuHttp(collect(range(1, 105))->map(fn ($i) => swuDocNumber($i))->all());
    Mail::fake();

    runScan();

    Mail::assertQueued(NewCardsEmail::class, fn ($mail) => $mail->newCards->count() === ImportCardsFromSwuApiJob::EMAIL_CARDS_LIMIT
        && $mail->total === 105);
});

it('una seconda scansione non segnala come nuove le carte già importate', function () {
    User::factory()->create();
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();
    runScan();

    $this->travel(2)->minutes(); // created_at ha la precisione dei secondi
    Mail::fake();              // azzera le mail registrate dal primo scan
    runScan();

    Mail::assertNotQueued(NewCardsEmail::class);
    expect(Card::count())->toBe(1);
});

it('mostra nel report admin quanti errori ci sono oltre a quelli elencati', function () {
    $error = SystemError::create(['source' => 'test', 'message' => 'Carta X', 'context' => ['error_message' => 'boom']]);

    $html = (new AdminScanReportEmail(collect([$error]), 7))->render();

    expect($html)->toContain('7 errori')->toContain('Gestione errori');
});

it('importa le varianti legandole all\'originale e creando il set promo sotto il suo set principale', function () {
    Expansion::create(['expansion' => 'ASH', 'rotation' => '1']);
    $original = makeCard(['cid' => '0694894752', 'expansion' => 'ASH']);
    fakeSwuHttp(variants: [swuDoc(4)]);
    Mail::fake();

    runScan();

    $variant = Card::where('cid', '2851839336')->firstOrFail();
    expect($variant->original_card_id)->toBe($original->id)
        ->and($variant->variant_code)->toBe('weekly-play')
        ->and($variant->expansion)->toBe('ASHWP')
        ->and($variant->id)->toBe('ASHWP1-2851839336')
        ->and(Expansion::where('expansion', 'ASHWP')->value('group_main_expansion'))->toBe('ASH');
});

it('una variante senza originale viene segnalata e non salvata', function () {
    fakeSwuHttp(variants: [swuDoc(3)]);
    Mail::fake();

    runScan();

    expect(Card::count())->toBe(0)
        ->and(SystemError::where('message', 'like', '%2537094666%')->exists())->toBeTrue();
});

it('salta le immagini delle varianti se disattivate', function () {
    config(['services.swu.variant_images' => false]);
    makeCard(['cid' => '0694894752', 'expansion' => 'ASH']);
    fakeSwuHttp(variants: [swuDoc(4)]);
    Mail::fake();

    runScan();

    expect(Card::where('cid', '2851839336')->value('front_art_path'))->toBeNull();
});

it('cards:scan --phase=variants accoda la fase varianti', function () {
    Queue::fake();

    Artisan::call('cards:scan', ['--phase' => 'variants']);

    Queue::assertPushed(ImportCardsFromSwuApiJob::class, fn ($job) => $job->phase === ImportCardsFromSwuApiJob::PHASE_VARIANTS && $job->page === 1 && $job->printing() === 'variant');
});

it('cards:scan rifiuta una fase sconosciuta', function () {
    Queue::fake();

    expect(Artisan::call('cards:scan', ['--phase' => 'boh']))->toBe(1);

    Queue::assertNothingPushed();
});

it('un job in coda serializzato prima dei piani 14 e 41 riparte dalla fase originali, stampe standard', function () {
    $job = (new ReflectionClass(ImportCardsFromSwuApiJob::class))->newInstanceWithoutConstructor();

    expect($job->phase)->toBe(ImportCardsFromSwuApiJob::PHASE_ORIGINALS)
        ->and($job->printing())->toBe('standard');
});

it('la release_date non cambia nelle scansioni successive di una carta già presente', function () {
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();

    // release_date = data di inserimento nel sito: scritta solo quando la carta nasce
    $this->travelTo(now()->subDays(10));
    runScan();
    $firstDate = Card::firstOrFail()->release_date->toDateString();
    expect($firstDate)->toBe(now()->toDateString());

    $this->travelBack();
    runScan();

    expect(Card::count())->toBe(1)
        ->and(Card::firstOrFail()->release_date->toDateString())->toBe($firstDate)
        ->and($firstDate)->not->toBe(now()->toDateString());
});

it('non accoda due volte la pagina successiva se la stessa pagina viene rielaborata', function () {
    fakeSwuHttp(routes: [SWU_URL.'printingType%5D=all*' => Http::response(swuPayload([swuDoc(0)], 3))]);
    Queue::fake();
    Mail::fake();

    // la coda riassegna il job se supera retry_after mentre il primo gira ancora: la pagina viene elaborata due volte
    $first = new ImportCardsFromSwuApiJob(1);
    $first->handle(app(TelegramService::class), app(CardImageDownloader::class));
    $again = new ImportCardsFromSwuApiJob(1, $first->runId);
    $again->handle(app(TelegramService::class), app(CardImageDownloader::class));

    Queue::assertPushed(ImportCardsFromSwuApiJob::class, 1);
    Queue::assertPushed(ImportCardsFromSwuApiJob::class, fn ($job) => $job->page === 2 && $job->runId === $first->runId);
});

it('aggiunge le carte nuove ai desideri solo di chi l\'ha chiesto, senza toccare quelli esistenti', function () {
    $collector = User::factory()->create(['wish_new_cards' => 3, 'wish_new_leaders_bases' => 1]);
    $other = User::factory()->create();
    $variant = swuDoc(2, ['id' => 'variante-hyperspace-0001', 'legacyUid' => '8888888888', 'cardNumber' => 260,
        'printingType' => ['slug' => 'variant'], 'variantType' => ['slug' => 'hyperspace', 'name' => 'Hyperspace'], 'card' => ['defaultCardPrinting' => ['legacyUid' => '1027393252']]]);
    fakeSwuHttp([swuDoc(0), swuDoc(2)], [$variant]);
    Mail::fake();

    runScan();
    // nel test la coda è sincrona: ristampe, varianti e chiusura dello scan sono già avvenute

    $byType = $collector->wishlistCards()->with('card')->get()->mapWithKeys(fn ($wish) => [$wish->card->type => $wish->quantity]);
    expect($byType->all())->toEqual(['Leader' => 1, 'Unità' => 3])
        ->and(Card::count())->toBe(3)
        ->and($other->wishlistCards()->count())->toBe(0);
});

it('uno scan ripreso conta come nuove anche le carte salvate dallo scan interrotto', function () {
    $collector = User::factory()->create(['wish_new_cards' => 3, 'wish_new_leaders_bases' => 1]);
    // lo scan interrotto era partito un'ora fa e aveva già salvato questa carta
    Cache::forever(ImportCardsFromSwuApiJob::UNFINISHED_KEY, now()->subHour()->toIso8601String());
    $saved = makeCard();
    $saved->forceFill(['created_at' => now()->subMinutes(30)])->save();
    fakeSwuHttp([swuDoc(0)]);
    Mail::fake();

    runScan();

    expect($collector->wishlistCards()->where('card_id', $saved->id)->value('quantity'))->toEqual(3)
        ->and(Cache::has(ImportCardsFromSwuApiJob::UNFINISHED_KEY))->toBeFalse();
});

it('si ferma con un errore chiaro se la risposta dell\'API ha una forma inattesa', function () {
    Sleep::fake();
    fakeSwuHttp(routes: [SWU_URL => Http::response(['data' => [], 'meta' => ['pagination' => []]])]);
    Mail::fake();

    expect(fn () => runScan())->toThrow(RuntimeException::class, 'risposta API inattesa, chiavi ricevute: data, meta');
});
