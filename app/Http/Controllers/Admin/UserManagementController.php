<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class UserManagementController extends Controller
{
    /**
     * Readable description of each permission (a permission missing here is shown with its technical name)
     * Descrizione leggibile di ogni permesso (uno che qui manca si mostra col nome tecnico)
     */
    protected const PERMISSION_LABELS = [
        'bot.notifications.receive' => 'Ricevere le notifiche del bot Telegram',
        'cards.import' => 'Importare le carte',
        'cards.manage' => 'Gestire le carte',
        'collections.manage-any' => 'Gestire le collezioni di tutti',
        'decks.manage-any' => 'Gestire i mazzi di tutti',
        'expansions.manage' => 'Gestire le espansioni',
        'log.viewer' => 'Leggere i log',
        'mails.test' => 'Vedere le anteprime delle email',
        'system.manage-errors' => 'Gestire gli errori di sistema',
        'users.manage' => 'Gestire gli utenti',
    ];

    /**
     * Lists the users, filtered by name/email and role
     * Elenca gli utenti, filtrabili per nome/email e per ruolo
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $role = (string) $request->query('ruolo');

        $users = User::with('roles')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($role !== '', fn ($q) => $q->whereHas('roles', fn ($q) => $q->where('name', $role)))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        $roles = Role::orderBy('name')->pluck('name');

        return view('admin.users.index', compact('users', 'roles', 'search', 'role'));
    }

    /**
     * Form to create a new user
     * Form di creazione di un utente
     */
    public function create(): View
    {
        $roles = Role::orderBy('name')->get();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Creates the user with a random password and emails the link to choose one
     * Crea l'utente con una password casuale e gli manda il link per sceglierne una
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->identityRules() + [
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Str::random(40),
        ]);
        $user->syncRoles($validated['roles'] ?? []);

        $sent = $this->trySend(fn () => $user->notify(new UserInvitationNotification(Password::createToken($user))));

        return redirect()->route('admin.users.edit', $user)
            ->with('status', $sent
                ? "{$user->name} è stato creato: ha ricevuto l'email per scegliere la password."
                : "{$user->name} è stato creato, ma l'email di invito non è partita: riprova con \"Invia reset password\".")
            ->with('status_level', $sent ? 'success' : 'warning');
    }

    /**
     * User page: data, access actions, roles/permissions and deletion
     * Scheda utente: dati, azioni di accesso, ruoli/permessi ed eliminazione
     */
    public function edit(Request $request, User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'isSelf' => $user->is($request->user()),
            'roles' => Role::orderBy('name')->get(),
            'permissions' => Permission::orderBy('name')->get(),
            'permissionLabels' => self::PERMISSION_LABELS,
            'viaRoles' => $user->getPermissionsViaRoles()->pluck('name')->all(),
            'stats' => [
                'Mazzi' => $user->decks()->distinct()->count('name'),
                'Carte in collezione' => (int) $user->collectionCards()->sum('quantity'),
                'Proxy' => (int) $user->proxyCards()->sum('quantity'),
                'Prestiti' => (int) $user->cardLoans()->sum('quantity'),
            ],
        ]);
    }

    /**
     * Changes name and email; a new email has to be verified again
     * Cambia nome ed email; un'email nuova va verificata di nuovo
     */
    public function updateDetails(Request $request, User $user): RedirectResponse
    {
        $user->fill($request->validate($this->identityRules($user)));
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged && ! $this->trySend(fn () => $user->sendEmailVerificationNotification())) {
            return $this->backToUser($user, 'Dati salvati, ma l\'email di verifica non è partita.', 'warning');
        }

        return $this->backToUser($user, $emailChanged ? 'Dati salvati: è stata inviata la verifica al nuovo indirizzo.' : 'Dati salvati.');
    }

    /**
     * Overwrites the user's roles and direct permissions with whatever was checked in the form
     * Sovrascrive ruoli e permessi diretti dell'utente con quanto selezionato nel form
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
        $roles = $validated['roles'] ?? [];
        $permissions = $validated['permissions'] ?? [];
        $losesAdmin = $user->hasRole('admin') && ! in_array('admin', $roles, true);

        if ($user->is($request->user())) {
            if ($losesAdmin) {
                return back()->withErrors(['roles' => 'Non puoi togliere a te stesso il ruolo admin.']);
            }

            $keepsAccess = in_array('users.manage', $permissions, true)
                || Role::whereIn('name', $roles)->whereHas('permissions', fn ($q) => $q->where('name', 'users.manage'))->exists();
            if (! $keepsAccess) {
                return back()->withErrors(['roles' => 'Non puoi togliere a te stesso l\'accesso alla gestione utenti.']);
            }
        }

        if ($losesAdmin && $this->isLastAdmin($user)) {
            return back()->withErrors(['roles' => 'Deve restare almeno un admin.']);
        }

        $user->syncRoles($roles);
        $user->syncPermissions($permissions);

        return $this->backToUser($user, 'Ruoli e permessi salvati.');
    }

    /**
     * Emails the password reset link (the admin never sees or chooses a password)
     * Manda il link di reset della password (l'admin non vede e non sceglie mai una password)
     */
    public function sendPasswordReset(User $user): RedirectResponse
    {
        $status = null;
        $sent = $this->trySend(function () use ($user, &$status) {
            $status = Password::sendResetLink(['email' => $user->email]);
        });

        if ($sent && $status === Password::RESET_LINK_SENT) {
            return $this->backToUser($user, "Email di reset inviata a {$user->email}.");
        }

        return $this->backToUser($user, $status === Password::RESET_THROTTLED
            ? 'Un\'email di reset è stata appena inviata: aspetta un minuto prima di riprovare.'
            : 'Invio dell\'email di reset non riuscito.', 'warning');
    }

    /**
     * Sends the verification email again
     * Rimanda l'email di verifica
     */
    public function sendVerification(User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return $this->backToUser($user, 'L\'email è già verificata.', 'warning');
        }

        return $this->trySend(fn () => $user->sendEmailVerificationNotification())
            ? $this->backToUser($user, "Email di verifica inviata a {$user->email}.")
            : $this->backToUser($user, 'Invio dell\'email di verifica non riuscito.', 'warning');
    }

    /**
     * Marks the email as verified without going through the link
     * Segna l'email come verificata senza passare dal link
     */
    public function markVerified(User $user): RedirectResponse
    {
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $this->backToUser($user, 'Email segnata come verificata.');
    }

    /**
     * Deletes the user; decks, collection, proxies and loans follow through the foreign keys
     * Elimina l'utente; mazzi, collezione, proxy e prestiti spariscono con le chiavi esterne
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['delete' => 'Non puoi eliminare te stesso da qui: usa la pagina del profilo.']);
        }
        if ($this->isLastAdmin($user)) {
            return back()->withErrors(['delete' => 'Deve restare almeno un admin.']);
        }

        $name = $user->name;
        $user->delete(); // ruoli e permessi li stacca il trait HasRoles

        return redirect()->route('admin.users.index')->with('status', "{$name} è stato eliminato.")->with('status_level', 'success');
    }

    /**
     * Rules for name and email, shared by create and edit
     * Regole di nome ed email, comuni a creazione e modifica
     *
     * @return array<string, array<int, mixed>>
     */
    protected function identityRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
        ];
    }

    protected function isLastAdmin(User $user): bool
    {
        return $user->hasRole('admin') && User::role('admin')->count() <= 1;
    }

    /**
     * Runs a mail sending without letting a mailer failure break the page
     * Esegue un invio mail senza che un errore del servizio di posta rompa la pagina
     */
    protected function trySend(Closure $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    protected function backToUser(User $user, string $message, string $level = 'success'): RedirectResponse
    {
        return redirect()->route('admin.users.edit', $user)->with('status', $message)->with('status_level', $level);
    }
}
