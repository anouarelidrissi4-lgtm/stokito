<?php

namespace App\Livewire\Inscriptions;

use App\Models\Project;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\CompanyRemoval;
use App\Support\CompanySignup;
use App\Support\Countries;
use App\Support\Impersonation;
use App\Support\PhoneLogin;
use App\Support\Plans;
use App\Support\VerificationCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Superadmin: every company that signed up, with its activity (2026-11-24). Reads raw tables, demo excluded.
 * 2026-11-28: « Gérer » panel per company: plan (Free / Pro / Premium) until any date, trial flag, account on/off,
 * email confirmed by hand, last time seen in the app, documents made.
 * 2026-12-05: full control: any end date (past = expired) or no end, company name and phone, users (name, email, role,
 * password, reset link, on/off), payments and this month's usage. Every action is written to the log.
 */
class Index extends Component
{
    use \App\Livewire\Concerns\ScrollsList;

    #[Url]
    public string $search = '';

    #[Url]
    public string $periode = 'all'; // 7 | 30 | 90 | all

    #[Url]
    public bool $actifs = false;

    /** column the list is sorted by (inscription / activite) and its direction (2027-01-01) */
    #[Url]
    public string $tri = 'inscription';

    #[Url]
    public string $sens = 'desc';

    public function trier(string $col): void
    {
        if (! in_array($col, ['inscription', 'activite'], true)) {
            return;
        }
        $this->sens = $this->tri === $col && $this->sens === 'desc' ? 'asc' : 'desc';
        $this->tri = $col;
    }

    /** company opened in the « Gérer » panel (?gerer=ID opens it from the Projets page) */
    #[Url(as: 'gerer')]
    public ?int $gererId = null;

    public string $tab = 'abo'; // abo | societe | users | activite

    public string $mPlan = 'free';

    public ?string $mUntil = null;

    public bool $mTrial = false;

    public bool $mNoEnd = false;

    public string $sName = '';

    public string $sSociete = '';

    public string $sPhone = '';

    /** email of the company's first administrator, and the superadmin's private notes (2026-12-09) */
    public string $sEmail = '';

    public string $sNotes = '';

    /** user being edited in the panel */
    public ?int $uId = null;

    public string $uName = '';

    public string $uEmail = '';

    public string $uPhone = '';

    public string $uRole = 'admin';

    public string $uPassword = '';

    /** « Supprimer la société »: the name typed again and the superadmin's own password */
    public bool $delOpen = false;

    public string $delNom = '';

    public string $delPassword = '';

    /** « Ajouter un compte » (2026-12-07): for people who cannot sign up on their own */
    public bool $cOpen = false;

    public string $cName = '';

    public string $cEmail = '';

    public string $cPhone = '';

    public string $cSociete = '';

    public string $cPays = 'MA';

    public string $cActivite = '';

    public string $cActiviteLibre = '';

    public string $cPassword = '';

    public bool $cMail = true;

    /** the account just made, with what to send to the client; shown until the box is closed */
    public ?array $cree = null;

    /** every request, not only the first one */
    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->isSuperAdmin(), 403);
    }

    public function mount(): void
    {
        if ($this->gererId) {
            $this->gerer($this->gererId);
        }
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'periode', 'actifs'], true)) {
            $this->resetPage();
        }
    }

    public function gerer(int $id): void
    {
        $p = Project::findOrFail($id);
        $this->gererId = $p->id;
        $this->tab = 'abo';
        $this->annulerUser();
        $this->reset('delOpen', 'delNom', 'delPassword');
        $this->chargerAbonnement($p);
        $this->sName = (string) $p->name;
        $this->sSociete = (string) DB::table('societe')->where('project_id', $p->id)->where('is_demo', false)->value('name');
        $this->sPhone = (string) $p->contact_phone;
        $this->sEmail = (string) $this->contactUser()?->email;
        $this->sNotes = (string) $p->notes;
        $this->resetValidation();
    }

    public function fermer(): void
    {
        $this->gererId = null;
        $this->annulerUser();
    }

    /* ---------------------------------------------------------------- new account */

    public function nouveauCompte(): void
    {
        $this->reset('cName', 'cEmail', 'cPhone', 'cSociete', 'cPays', 'cActivite', 'cActiviteLibre', 'cMail', 'cree');
        $this->cPassword = $this->motDePasse();
        $this->cOpen = true;
        $this->resetValidation();
    }

    public function fermerCompte(): void
    {
        $this->reset('cOpen', 'cree', 'cPassword');
        $this->resetValidation();
    }

    /** 8 characters easy to read on a phone and to dictate: no 0/o, 1/l/i */
    protected function motDePasse(): string
    {
        $abc = 'abcdefghjkmnpqrstuvwxyz23456789';

        return implode('', array_map(fn () => $abc[random_int(0, strlen($abc) - 1)], range(1, 8)));
    }

    public function creerCompte(): void
    {
        $this->cName = trim($this->cName);
        $this->cEmail = mb_strtolower(trim($this->cEmail));
        $this->cPhone = trim($this->cPhone);
        $this->cSociete = trim($this->cSociete);
        $this->cActiviteLibre = trim($this->cActiviteLibre);

        $this->validate([
            'cName' => 'required|string|max:120',
            'cEmail' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'cPhone' => ['required', 'string', 'max:40', function ($attribute, $value, $fail) {
                $number = PhoneLogin::normalize($value, $this->cPays);
                if (! $number) {
                    $fail('Numéro WhatsApp incomplet.');
                } elseif ($this->cEmail === '' && User::where('phone', $number)->exists()) {
                    $fail('Un compte existe déjà avec ce numéro.');
                }
            }],
            'cSociete' => 'nullable|string|max:120',
            'cPays' => ['required', Rule::in(array_keys(Countries::ALL))],
            'cActivite' => ['nullable', Rule::in(array_merge(array_keys(\App\Support\ProductFormFields::activites()), ['autre']))],
            'cActiviteLibre' => 'nullable|string|max:100',
            'cPassword' => 'required|string|min:8|max:60',
        ], ['cEmail.unique' => 'Un compte existe déjà avec cet email.'],
            ['cName' => 'nom', 'cEmail' => 'email', 'cPhone' => 'numéro WhatsApp', 'cSociete' => 'société', 'cPays' => 'pays', 'cPassword' => 'mot de passe', 'cActiviteLibre' => 'type d’activité']);

        $company = $this->cSociete ?: $this->cName;
        $user = CompanySignup::create(['company' => $company, 'country' => $this->cPays, 'name' => $this->cName,
            'email' => $this->cEmail, 'phone' => $this->cPhone, 'password' => $this->cPassword,
            'activite' => $this->cActivite, 'activite_libre' => $this->cActiviteLibre], 'admin');

        $mail = false;
        $veutMail = $this->cMail && $this->cEmail !== '';
        if ($veutMail) {
            // never lose the account because the mail server is down
            try {
                $user->notify(new \App\Notifications\WelcomeStokito($company));
                $mail = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $message = "Bonjour {$this->cName}, votre compte Stokito est prêt.\n\n"
            .'Connexion : '.route('login')."\n"
            .($this->cEmail !== '' ? "Email : {$this->cEmail}" : "Numéro : {$this->cPhone}")."\n"
            ."Mot de passe : {$this->cPassword}\n\n"
            .'Vous pouvez changer le mot de passe dans « Profil ».';

        $this->cree = ['projet' => $user->project_id, 'nom' => $this->cName, 'email' => $this->cEmail, 'mail' => $mail,
            'mail_voulu' => $veutMail, 'message' => $message,
            'wa' => 'https://wa.me/'.\App\Support\Relance::phone($this->cPhone, $this->cPays).'?text='.rawurlencode($message)];

        Log::info('superadmin.creer_compte', ['par' => auth()->id(), 'projet' => $user->project_id, 'user' => $user->id]);
        $this->reset('cPassword', 'search', 'periode', 'actifs');
        $this->resetPage();
    }

    /* ---------------------------------------------------------------- subscription */

    protected function chargerAbonnement(Project $p): void
    {
        // the stored plan, even when it has expired, so its date can be corrected
        $this->mPlan = array_key_exists((string) $p->plan, Plans::LABELS) ? $p->plan : 'free';
        $this->mTrial = $this->mPlan !== 'free' && (bool) $p->plan_trial;
        $this->mNoEnd = $this->mPlan !== 'free' && ! $p->plan_ends_at;
        $this->mUntil = ($this->mPlan !== 'free' && $p->plan_ends_at) ? $p->plan_ends_at->format('Y-m-d') : now()->format('Y-m-d');
    }

    /** the date in the field, or today when it is empty or unreadable */
    protected function dateSaisie(): Carbon
    {
        try {
            return $this->mUntil ? Carbon::parse($this->mUntil)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    /** choosing a paid plan proposes 1 year from today when the date is today or already past (it was saved as « until today » and the client fell back to Free) */
    public function updatedMPlan(): void
    {
        if ($this->mPlan !== 'free' && ! $this->mNoEnd && $this->dateSaisie()->lte(today())) {
            $this->mUntil = today()->addMonthsNoOverflow(12)->format('Y-m-d');
        }
    }

    /** unticking « essai » while the date is still a trial date (15 days at most) is a paid activation: 1 year proposed */
    public function updatedMTrial(): void
    {
        if (! $this->mTrial && $this->mPlan !== 'free' && ! $this->mNoEnd && $this->dateSaisie()->lte(today()->addDays(15))) {
            $this->mUntil = today()->addMonthsNoOverflow(12)->format('Y-m-d');
        }
    }

    /** + / - months, counted from the date in the field; adding to a date already past starts from today */
    public function duree(int $months): void
    {
        $base = $this->dateSaisie();
        if ($months > 0 && $base->lt(today())) {
            $base = today();
        }
        $this->mUntil = $base->addMonthsNoOverflow($months)->format('Y-m-d');
        $this->mNoEnd = false;
    }

    public function jours(int $days): void
    {
        $base = $this->dateSaisie();
        if ($days > 0 && $base->lt(today())) {
            $base = today();
        }
        $this->mUntil = $base->addDays($days)->format('Y-m-d');
        $this->mNoEnd = false;
    }

    public function enregistrerPlan(): void
    {
        $rules = ['mPlan' => 'required|in:'.implode(',', array_keys(Plans::LABELS))];
        $dated = $this->mPlan !== 'free' && ! $this->mNoEnd;      // Free has no end date
        if ($dated) {
            $rules['mUntil'] = 'required|date|after:2020-01-01|before:2100-01-01';
        }
        $this->validate($rules, ['mUntil.required' => 'Choisissez jusqu’à quelle date.', 'mUntil.after' => 'Date trop ancienne.', 'mUntil.before' => 'Date trop lointaine.'],
            ['mUntil' => 'date de fin']);
        if ($dated && Carbon::parse($this->mUntil)->endOfDay()->isPast()) {
            // « Free » is chosen with the Free button, not with a past date
            $this->addError('mUntil', 'Cette date est déjà passée : le client resterait en Free. Choisissez +1 mois, +6 mois ou +1 an.');

            return;
        }
        $p = Project::findOrFail($this->gererId);

        if ($this->mPlan === 'free') {
            $p->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_period' => null, 'plan_trial' => false])->save();
            $detail = '';
        } elseif ($this->mNoEnd) {
            $p->forceFill(['plan' => $this->mPlan, 'plan_ends_at' => null, 'plan_period' => null, 'plan_trial' => false])->save();
            $this->mTrial = false;
            $detail = ' sans date de fin';
        } else {
            $until = Carbon::parse($this->mUntil)->endOfDay();
            $p->forceFill(['plan' => $this->mPlan, 'plan_ends_at' => $until, 'plan_trial' => $this->mTrial,
                'plan_period' => now()->diffInMonths($until) >= 11 ? 'annee' : 'trimestre'])->save();
            $detail = ($this->mTrial ? ' (essai)' : '').' jusqu’au '.$until->format('d/m/Y');
        }
        $this->journal('plan', ['plan' => $p->plan, 'jusqu_au' => $p->plan_ends_at?->toDateString(), 'essai' => (bool) $p->plan_trial]);
        session()->flash('success', $p->name.' : plan '.Plans::LABELS[$this->mPlan].$detail.'.');
    }

    /** stops the paid plan now; its name is kept so it can be reopened with a new date */
    public function expirer(): void
    {
        $p = Project::findOrFail($this->gererId);
        if (Plans::effective($p) === 'free') {
            return;
        }
        $p->forceFill(['plan_ends_at' => today()->subDay()->endOfDay()])->save();
        $this->chargerAbonnement($p);
        $this->journal('expirer', ['plan' => $p->plan]);
        session()->flash('success', $p->name.' : abonnement arrêté, le client est en Free.');
    }

    /* ---------------------------------------------------------------- company */

    public function basculerCompte(): void
    {
        $p = Project::findOrFail($this->gererId);
        $p->forceFill(['is_active' => ! $p->is_active])->save();
        $this->journal('compte', ['actif' => (bool) $p->is_active]);
        session()->flash('success', $p->name.' : compte '.($p->is_active ? 'réactivé' : 'désactivé (plus de connexion possible)').'.');
    }

    public function enregistrerSociete(): void
    {
        $cu = $this->contactUser();
        $this->sEmail = trim($this->sEmail);
        $this->validate([
            'sEmail' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cu?->id)],
            'sNotes' => 'nullable|string|max:2000',
            'sName' => 'required|string|max:255',
            'sSociete' => 'required|string|max:255',
            'sPhone' => 'nullable|string|max:30',
        ], [], ['sName' => 'nom du projet', 'sSociete' => 'nom de la société', 'sPhone' => 'téléphone', 'sEmail' => 'email', 'sNotes' => 'notes']);
        if ($cu && $this->sEmail === '' && ! $cu->phone) {
            $this->addError('sEmail', 'Il faut au moins un email ou un numéro pour se connecter.');

            return;
        }
        $p = Project::findOrFail($this->gererId);
        $p->forceFill(['name' => trim($this->sName), 'contact_phone' => trim($this->sPhone) ?: null, 'notes' => trim($this->sNotes) ?: null])->save();
        if ($cu && $this->sEmail !== (string) $cu->email) {
            $cu->forceFill(['email' => $this->sEmail ?: null])->save();
        }
        DB::table('societe')->where('project_id', $p->id)->where('is_demo', false)->update(['name' => trim($this->sSociete), 'updated_at' => now()]);
        $this->journal('societe');
        session()->flash('success', 'Informations de '.$p->name.' enregistrées.');
    }

    /* ---------------------------------------------------------------- users */

    /** a user of the opened company; the platform account itself is only changed from « Profil » */
    protected function cible(int $userId): User
    {
        return User::where('project_id', $this->gererId)->where('is_demo', false)->where('is_superadmin', false)->findOrFail($userId);
    }

    protected function dernierAdmin(User $u): bool
    {
        return $u->role === 'admin' && $u->isActive()
            && ! User::where('project_id', $u->project_id)->where('is_demo', false)->where('role', 'admin')->where('id', '!=', $u->id)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))->exists();
    }

    public function editerUser(int $userId): void
    {
        $u = $this->cible($userId);
        $this->uId = $u->id;
        $this->uName = (string) $u->name;
        $this->uEmail = (string) $u->email;
        $this->uPhone = $u->phone ? '+'.$u->phone : '';
        $this->uRole = $u->role === 'admin' ? 'admin' : 'user';
        $this->uPassword = '';
        $this->resetValidation();
    }

    public function annulerUser(): void
    {
        $this->uId = null;
        $this->uName = $this->uEmail = $this->uPhone = $this->uPassword = '';
        $this->uRole = 'admin';
    }

    public function enregistrerUser(): void
    {
        $u = $this->cible((int) $this->uId);
        $this->uEmail = trim($this->uEmail);
        $this->validate([
            'uName' => 'required|string|max:255',
            'uEmail' => ['nullable', 'required_without:uPhone', 'email', 'max:255', Rule::unique('users', 'email')->ignore($u->id)],
            'uPhone' => ['nullable', 'string', 'max:40', function ($attribute, $value, $fail) use ($u) {
                $number = PhoneLogin::normalize($value, $this->paysDuClient());
                if (! $number) {
                    $fail('Numéro incomplet.');
                } elseif (User::where('phone', $number)->where('id', '!=', $u->id)->exists()) {
                    $fail('Ce numéro sert déjà à un autre compte.');
                }
            }],
            'uRole' => 'required|in:admin,user',
            'uPassword' => 'nullable|string|min:8',
        ], [], ['uName' => 'nom', 'uEmail' => 'email', 'uPhone' => 'numéro', 'uRole' => 'rôle', 'uPassword' => 'mot de passe']);

        if ($this->uRole !== 'admin' && $this->dernierAdmin($u)) {
            $this->addError('uRole', 'C’est le seul administrateur actif de la société.');

            return;
        }

        $name = trim($this->uName);
        $number = PhoneLogin::normalize($this->uPhone, $this->paysDuClient());
        $data = ['name' => $name, 'email' => $this->uEmail ?: null, 'role' => $this->uRole, 'phone' => $number];
        if ($number !== $u->phone) {
            $data['phone_verified_at'] = null;
        }
        if ($name !== $u->name) {
            [$first, $last] = array_pad(explode(' ', $name, 2), 2, '');
            $data += ['first_name' => $first, 'last_name' => $last];
        }
        $password = $this->uPassword;
        if ($password !== '') {
            $data['password'] = $password;                       // hashed by the model cast
            $data['remember_token'] = Str::random(60);
        }
        $changed = array_keys(array_filter(['email' => $this->uEmail !== (string) $u->email, 'numero' => $number !== $u->phone, 'role' => $this->uRole !== $u->role, 'password' => $password !== '']));
        $u->forceFill($data)->save();
        if ($password !== '') {
            $this->fermerSessions($u);
        }
        $this->journal('utilisateur', ['user' => $u->id, 'modifie' => $changed]);
        $this->annulerUser();
        session()->flash('success', $u->name.' enregistré'.($password !== '' ? ' avec son nouveau mot de passe' : '').'.');
    }

    /** whose email the « Société » tab edits: the first administrator of the opened company (never the platform account) */
    protected function contactUser(): ?User
    {
        return $this->gererId
            ? User::where('project_id', $this->gererId)->where('is_demo', false)->where('is_superadmin', false)->orderByRaw("role = 'admin' desc")->orderBy('id')->first()
            : null;
    }

    protected function paysDuClient(): string
    {
        return Project::find($this->gererId)?->country_code ?: 'MA';
    }

    public function envoyerLien(int $userId): void
    {
        $u = $this->cible($userId);
        if (! $u->email) {
            return;
        }
        $status = Password::sendResetLink(['email' => $u->email]);
        $this->journal('lien_mot_de_passe', ['user' => $u->id, 'statut' => $status]);
        $status === Password::RESET_LINK_SENT
            ? session()->flash('success', 'Lien envoyé à '.$u->email.'.')
            : session()->flash('error', 'Lien non envoyé : réessayez dans quelques minutes.');
    }

    public function basculerUser(int $userId): void
    {
        $u = $this->cible($userId);
        if ($u->isActive() && $this->dernierAdmin($u)) {
            session()->flash('error', 'C’est le seul administrateur actif : désactivez plutôt le compte de la société.');

            return;
        }
        $u->forceFill(['status' => $u->isActive() ? 'inactive' : 'active'])->save();
        if (! $u->isActive()) {
            $this->fermerSessions($u);
        }
        $this->journal('utilisateur_statut', ['user' => $u->id, 'statut' => $u->status]);
        session()->flash('success', $u->name.($u->isActive() ? ' réactivé.' : ' désactivé : il ne peut plus se connecter.'));
    }

    public function confirmerEmail(int $userId): void
    {
        $u = User::where('project_id', $this->gererId)->where('is_demo', false)->findOrFail($userId);
        VerificationCode::confirm($u, $u->email ? 'email' : 'whatsapp');
        $this->journal('compte_confirme', ['user' => $u->id]);
        session()->flash('success', ($u->email ? 'Email' : 'Numéro').' de '.$u->name.' marqué comme confirmé.');
    }

    protected function fermerSessions(User $u): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->delete();
        }
    }

    /* ---------------------------------------------------------------- enter the account, delete the company */

    /** without a user: the first active administrator */
    public function entrer(?int $userId = null)
    {
        $u = $userId ? $this->cible($userId) : User::where('project_id', $this->gererId)->where('is_demo', false)->where('is_superadmin', false)
            ->orderByRaw("role = 'admin' desc")->orderByRaw("status = 'inactive'")->orderBy('id')->firstOrFail();
        Impersonation::start($u);
        $this->skipRender();

        return $this->redirect(route('dashboard'));
    }

    public function supprimer(): void
    {
        $p = Project::findOrFail($this->gererId);
        $this->resetValidation();
        if ($why = CompanyRemoval::refusal($p)) {
            $this->addError('delNom', $why);

            return;
        }
        $nom = trim((string) (DB::table('societe')->where('project_id', $p->id)->where('is_demo', false)->value('name') ?: $p->name));
        if (trim($this->delNom) !== $nom) {
            $this->addError('delNom', 'Écrivez exactement : '.$nom);

            return;
        }
        if (! Hash::check($this->delPassword, auth()->user()->password)) {
            $this->addError('delPassword', 'Mot de passe incorrect.');

            return;
        }
        $path = CompanyRemoval::delete($p);
        $this->journal('supprimer', ['societe' => $nom, 'sauvegarde' => basename($path)]);
        $this->fermer();
        $this->reset('delOpen', 'delNom', 'delPassword');
        session()->flash('success', $nom.' supprimée. Une sauvegarde est gardée sur le serveur ('.basename($path).').');
    }

    /**
     * The trash button of a row (2026-12-05), for people who only signed up to look around. A company that made no
     * document and paid nothing goes after one confirm box (the backup file is still written). Any other one opens the
     * full « Supprimer » section: its name and the superadmin's password.
     */
    public function jeter(int $id): void
    {
        $p = Project::findOrFail($id);
        $nom = trim((string) (DB::table('societe')->where('project_id', $p->id)->where('is_demo', false)->value('name') ?: $p->name));
        if ($why = CompanyRemoval::refusal($p)) {
            $this->dispatch('stk-toast', type: 'error', message: $nom.' : '.$why);

            return;
        }
        if ($this->aTravaille($p)) {
            $this->gerer($p->id);
            $this->tab = 'societe';
            $this->delOpen = true;
            $this->dispatch('stk-toast', type: 'error', message: $nom.' a des documents ou un abonnement payé : confirmez avec son nom et votre mot de passe.');

            return;
        }
        $path = CompanyRemoval::delete($p);
        $this->journal('supprimer', ['projet' => $p->id, 'societe' => $nom, 'sauvegarde' => basename($path)]);
        if ($this->gererId === $p->id) {
            $this->fermer();
        }
        $this->dispatch('stk-toast', type: 'success', message: $nom.' supprimée. Une sauvegarde est gardée sur le serveur.');
    }

    protected function aTravaille(Project $p): bool
    {
        foreach (['devis', 'factures', 'bon_livraisons', 'commandes_clients', 'commande_fournisseurs', 'factures_achat'] as $table) {
            if (DB::table($table)->where('project_id', $p->id)->exists()) {
                return true;
            }
        }

        return (Plans::effective($p) !== 'free' && ! $p->plan_trial)
            || SubscriptionPayment::where('project_id', $p->id)->where('status', 'completed')->exists();
    }

    protected function journal(string $action, array $context = []): void
    {
        Log::info('superadmin.'.$action, $context + ['par' => auth()->id(), 'projet' => $this->gererId]);
    }

    /* ---------------------------------------------------------------- reading */

    protected function base()
    {
        $count = fn ($table) => DB::table($table)->whereColumn("{$table}.project_id", 'p.id')->where("{$table}.is_demo", false)->selectRaw('count(*)');
        $first = fn ($col) => DB::table('users')->whereColumn('users.project_id', 'p.id')->where('users.is_demo', false)
            ->orderByRaw("users.role = 'admin' desc")->orderBy('users.id')->limit(1)->select("users.{$col}");

        return DB::table('projects as p')
            ->where('p.name', '!=', 'Demo')
            ->whereNotExists(fn ($q) => $q->from('users')->whereColumn('users.project_id', 'p.id')->where('users.is_demo', true))
            ->select('p.id', 'p.name', 'p.country_code', 'p.contact_phone', 'p.signup_source', 'p.signup_activite', 'p.is_active', 'p.created_at', 'p.plan', 'p.plan_ends_at', 'p.plan_trial', 'p.notes')
            ->selectSub(DB::table('societe')->whereColumn('societe.project_id', 'p.id')->where('societe.is_demo', false)->limit(1)->select('societe.name'), 'societe')
            ->selectSub($first('name'), 'admin_name')
            ->selectSub($first('email'), 'admin_email')
            ->selectSub($first('email_verified_at'), 'verified_at')
            ->selectSub($first('phone_verified_at'), 'phone_verified_at')
            ->selectSub(DB::table('users')->whereColumn('users.project_id', 'p.id')->where('users.is_demo', false)->selectRaw('max(users.last_seen_at)'), 'last_seen')
            ->selectSub($count('products'), 'nb_products')
            ->selectSub($count('clients'), 'nb_clients')
            ->selectSub($count('devis'), 'nb_devis')
            ->selectSub($count('factures'), 'nb_factures')
            ->selectSub(DB::table('factures')->whereColumn('factures.project_id', 'p.id')->where('factures.is_demo', false)->selectRaw('max(factures.created_at)'), 'last_facture')
            ->selectSub(DB::table('devis')->whereColumn('devis.project_id', 'p.id')->where('devis.is_demo', false)->selectRaw('max(devis.created_at)'), 'last_devis');
    }

    /** everything the « Gérer » panel shows */
    protected function details(int $id): ?array
    {
        $p = Project::find($id);
        if (! $p) {
            return null;
        }
        $of = fn ($t) => DB::table($t)->where('project_id', $p->id)->where('is_demo', false);
        $n = fn ($t) => $of($t)->count();
        $users = User::where('project_id', $p->id)->where('is_demo', false)->orderByRaw("role = 'admin' desc")->orderBy('id')->get();
        $docs = collect(['devis', 'bon_livraisons', 'factures', 'commande_fournisseurs', 'caisse_tickets'])
            ->map(fn ($t) => $of($t)->max('created_at'))->filter()->max();
        $month = fn ($t) => $of($t)->where('created_at', '>=', now()->startOfMonth());

        return [
            'project' => $p,
            'refus' => CompanyRemoval::refusal($p),
            'societe' => $of('societe')->value('name'),
            'users' => $users,
            'contact' => $this->contactUser(),
            'effectif' => Plans::effective($p),
            'counts' => ['Produits' => $n('products'), 'Clients' => $n('clients'), 'Devis' => $n('devis'), 'Bons de livraison' => $n('bon_livraisons'),
                'Factures' => $n('factures'), 'Bons de commande' => $n('commande_fournisseurs'), 'Tickets de caisse' => $n('caisse_tickets')],
            'mois' => ['Factures' => $month('factures')->count(),
                'Scans IA' => $month('ai_scans')->where('kind', 'facture_fournisseur')->where('status', 'ok')->count(),
                'Questions Copilot' => $month('ai_scans')->where('kind', 'copilot')->where('status', 'ok')->count()],
            'paiements' => SubscriptionPayment::where('project_id', $p->id)->where('status', '!=', 'created')->latest()->limit(10)->get(),
            'lastSeen' => $users->pluck('last_seen_at')->filter()->max(),
            'lastDoc' => $docs ? Carbon::parse($docs) : null,
            'whatsapp' => $p->contact_phone ? \App\Support\Relance::phone($p->contact_phone, $p->country_code ?: 'MA') : null,
        ];
    }

    public function render()
    {
        // the platform owner's own company is not a sign-up: out of the list and of the figures (2027-01-01)
        $mine = User::where('is_superadmin', true)->whereNotNull('project_id')->pluck('project_id')->all();
        $all = DB::query()->fromSub($this->base(), 'x')->whereNotIn('id', $mine);
        $stats = (clone $all)->selectRaw("count(*) as total,
            sum(created_at >= ?) as d7, sum(created_at >= ?) as d30,
            sum(nb_devis + nb_factures > 0) as actifs, sum(verified_at is not null or phone_verified_at is not null) as verifies,
            sum(signup_source = 'self') as self", [now()->subDays(7), now()->subDays(30)])->first();
        $pays = (clone $all)->selectRaw('coalesce(country_code, \'MA\') as cc, count(*) as n')->groupBy('cc')->orderByDesc('n')->pluck('n', 'cc');

        $rows = (clone $all)
            ->when($this->periode !== 'all', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $this->periode)))
            ->when($this->actifs, fn ($q) => $q->whereRaw('nb_devis + nb_factures > 0'))
            ->when(trim($this->search) !== '', function ($q) {
                $t = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('societe', 'like', $t)->orWhere('admin_email', 'like', $t)->orWhere('admin_name', 'like', $t)->orWhere('contact_phone', 'like', $t)->orWhere('notes', 'like', $t));
            })
            // last connexion: those who never came stay at the bottom, whatever the direction
            ->when($this->tri === 'activite', fn ($q) => $q->orderByRaw('last_seen is null')->orderBy('last_seen', $this->sens === 'asc' ? 'asc' : 'desc'))
            ->orderBy('created_at', $this->tri === 'inscription' && $this->sens === 'asc' ? 'asc' : 'desc')
            ->paginate(...$this->scrollPage());

        return view('livewire.inscriptions.index', [
            'rows' => $rows, 'stats' => $stats, 'pays' => $pays,
            'pays_liste' => Countries::options(),
            'mine' => $mine,   // no trash button on these
            'g' => $this->gererId ? $this->details($this->gererId) : null,
        ])->layout('layouts.app');
    }
}
