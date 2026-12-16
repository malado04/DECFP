<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use Auditable, HasFactory, HasRoles, Notifiable;

    // ------------------------------
    // ATTRIBUTS
    // ------------------------------
    protected $fillable = [
        // Informations personnelles
        'first_name',
        'last_name',
        'name',                  // nom complet (peut être généré automatiquement)
        'email',
        'password',
        'sex',
        'birthdate',
        'national_id',
        'phone',
        'profile_photo_path',

        // Informations professionnelles / organisationnelles
        'centre_id',             // lien facultatif vers un centre
        'role',                  // rôle initial
        'status',                // actif / inactif
        'position',              // fonction ou poste
        'department',            // département ou service
        'hired_at',              // date d’affectation ou embauche
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'birthdate' => 'date',
        'hired_at' => 'datetime',
        'password' => 'hashed',
    ];

    // ------------------------------
    // RELATIONS
    // ------------------------------
    public function centre()
    {
        return $this->belongsTo(Centre::class);
    }

    public function scoresEntered(): HasMany
    {
        return $this->hasMany(Score::class, 'entered_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // ------------------------------
    // ROLE CHECKS
    // ------------------------------
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    public function isMinistere(): bool
    {
        return $this->hasRole('ministere');
    }

    public function isRegionalAdmin(): bool
    {
        return $this->hasRole('regional-admin');
    }

    public function isCentreAdmin(): bool
    {
        return $this->hasRole('centre-admin');
    }

    public function isJury(): bool
    {
        return $this->hasRole('jury');
    }

    public function isEtudiant(): bool
    {
        return $this->hasRole('etudiant');
    }

    public function isSecretaire(): bool
    {
        return $this->hasRole('secretaire');
    }

    public function isLecteur(): bool
    {
        return $this->hasRole('lecteur');
    }

    // ------------------------------
    // ACCESSEURS
    // ------------------------------
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    // ------------------------------
    // ADMINLTE INTEGRATION
    // ------------------------------
    public function adminlte_image(): string
    {
        return $this->profile_photo_path ? asset('storage/'.$this->profile_photo_path) : asset('images/logo.png');
    }

    public function adminlte_desc(): string
    {
        return match ($this->primaryRole()) {
            'super-admin' => 'Super Administrateur',
            'ministere' => 'Ministère',
            'regional-admin' => 'Administrateur Régional',
            'centre-admin' => 'Administrateur de Centre',
            'jury' => 'Jury',
            'etudiant' => 'Étudiant',
            'secretaire' => 'Secrétaire',
            'lecteur' => 'Lecteur',
            default => 'Utilisateur',
        };
    }

    public function adminlte_profile_url(): string
    {
        return route('profile.edit');
    }

    // ------------------------------
    // CLOISONNEMENT PAR CENTRE
    // ------------------------------

    /** Rôles qui voient l'ensemble des centres. */
    public const GLOBAL_ROLES = ['super-admin', 'ministere'];

    /** Rôle principal (Spatie), utilisé pour l'affichage et la redirection. */
    public function primaryRole(): ?string
    {
        return $this->getRoleNames()->first() ?? $this->role;
    }

    /**
     * Identifiants des centres accessibles, ou null si l'utilisateur voit tout.
     */
    public function accessibleCentreIds(): ?array
    {
        if ($this->hasAnyRole(self::GLOBAL_ROLES)) {
            return null;
        }

        if ($this->hasRole('regional-admin')) {
            $region = $this->centre?->region;

            return $region
                ? Centre::where('region', $region)->pluck('id')->all()
                : [];
        }

        return $this->centre_id ? [$this->centre_id] : [];
    }

    public function canAccessCentre($centreId): bool
    {
        $ids = $this->accessibleCentreIds();

        return $ids === null || in_array((int) $centreId, array_map('intval', $ids), true);
    }

    /** Route du tableau de bord adapté au rôle. */
    public function dashboardRoute(): string
    {
        return match (true) {
            $this->hasRole('super-admin') => 'admin.dashboard.admin',
            $this->hasRole('ministere') => 'admin.dashboard.ministere',
            $this->hasRole('regional-admin') => 'admin.dashboard.region',
            $this->hasAnyRole(['centre-admin', 'secretaire']) => 'admin.dashboard.centre',
            $this->hasAnyRole(['jury', 'lecteur']) => 'admin.dashboard.jury',
            default => 'admin.dashboard.student',
        };
    }

    // ------------------------------
    // AUTH
    // ------------------------------
    public function getAuthPassword(): string
    {
        return $this->password;
    }
}
