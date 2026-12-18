<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Suspendable;
use App\Notifications\ResetPasswordNotification;
use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['company_id', 'name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
#[ObservedBy([UserObserver::class])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, RecordsActivity, SoftDeletes, Suspendable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('User')
            ->logOnly(['company_id', 'name', 'email', 'suspended'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => 'User '.$event);
    }

    public function syncLoggedRole(string $role): void
    {
        $previous = $this->roles()->pluck('name')->first();
        $this->syncRoles([$role]);

        if ($previous === $role) {
            return;
        }

        activity()
            ->useLog('User')
            ->event('updated')
            ->performedOn($this)
            ->withChanges([
                'attributes' => ['role' => $role],
                'old' => ['role' => $previous],
            ])
            ->log('User updated');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'suspended' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasOne<UserSetting, $this>
     */
    public function setting(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * Match the name or e-mail address; the term is already escaped for LIKE.
     *
     * @param  Builder<User>  $query
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        $query->where(function (Builder $inner) use ($search) {
            $inner->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    /**
     * The reset mail is queued (Redis) instead of sent inside the request.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * @return array{id: int, name: string, email: string, roles: array<int, string>, company: array{id: int, name: string}|null, settings: array{appearance: array{color: string, surface: string|null, preset: string, menu_mode: string, dark_light: string}, lang: string, avatar_url: string|null}}
     */
    public function toSessionArray(): array
    {
        $setting = $this->setting()->firstOrCreate([], [
            'appearance' => UserSetting::DEFAULT_APPEARANCE,
            'lang' => 'en',
        ]);

        $this->loadMissing('company:id,name');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->getRoleNames()->values()->all(),
            'company' => $this->company === null ? null : [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ],
            'settings' => $setting->toSettingsArray(),
        ];
    }

    /**
     * @return Builder<Customer>
     */
    public function visibleCustomers(): Builder
    {
        $query = Customer::query();

        if (! $this->isSuperAdmin()) {
            $query->whereKey($this->tenantCustomerId());
        }

        return $query;
    }

    /**
     * @return Builder<Company>
     */
    public function visibleCompanies(): Builder
    {
        $query = Company::query();

        if (! $this->isSuperAdmin()) {
            $query->where('customer_id', $this->tenantCustomerId());
        }

        return $query;
    }

    /**
     * @return Builder<User>
     */
    /**
     * Super-admin sees every website. An admin sees the websites of their
     * customer's companies. A user sees only websites that list their id.
     *
     * @return Builder<WebSite>
     */
    public function visibleWebsites(): Builder
    {
        $query = WebSite::query();

        if ($this->isSuperAdmin()) {
            return $query;
        }

        if ($this->hasRole(Role::Admin)) {
            return $query->whereIn('company_id', $this->visibleCompanies()->select('id'));
        }

        return $query->whereJsonContains('allowed_users', $this->id);
    }

    /**
     * Super-admin sees every content type. An admin sees types on the websites
     * of their customer's companies. A user does not manage content types.
     *
     * @return Builder<ContentType>
     */
    public function visibleContentTypes(): Builder
    {
        $query = ContentType::query();

        if ($this->isSuperAdmin()) {
            return $query;
        }

        if ($this->hasRole(Role::Admin)) {
            return $query->whereIn('website_id', $this->visibleWebsites()->select('id'));
        }

        return $query->whereRaw('0 = 1');
    }

    /**
     * @return Builder<User>
     */
    public function visibleUsers(): Builder
    {
        $query = static::query()->whereNotNull('company_id');

        if (! $this->isSuperAdmin()) {
            $customerId = $this->tenantCustomerId();
            $query->whereHas('company', fn (Builder $company) => $company->where('customer_id', $customerId));
        }

        return $query;
    }

    public function tenantCustomerId(): int
    {
        return (int) ($this->company?->customer_id ?? 0);
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * @return HasManyThrough<Contact, Integration, $this>
     */
    public function contacts(): HasManyThrough
    {
        return $this->hasManyThrough(
            Contact::class,
            Integration::class,
            'user_id',
            'integration_id',
        );
    }

    /**
     * @return HasMany<Integration, $this>
     */
    public function integrations(): HasMany
    {
        return $this->hasMany(Integration::class);
    }

    /**
     * @return Builder<Conversation>
     */
    public function visibleConversations(): Builder
    {
        $query = Conversation::query();

        if ($this->isSuperAdmin()) {
            return $query;
        }

        if ($this->hasRole(Role::Admin)) {
            $customerId = $this->tenantCustomerId();

            return $query->whereHas('user.company', fn (Builder $company) => $company->where('customer_id', $customerId));
        }

        return $query->where('user_id', $this->id);
    }

    /**
     * Types a category may be filed under. A user reaches the types of websites
     * assigned to them. Staff reach every type of their customer.
     *
     * @return Builder<CategoryType>
     */
    public function assignableCategoryTypes(): Builder
    {
        $query = CategoryType::query();

        if ($this->isSuperAdmin()) {
            return $query;
        }

        if ($this->hasRole(Role::Admin)) {
            return $query->where('customer_id', $this->tenantCustomerId());
        }

        return $query->whereIn('website_id', $this->visibleWebsites()->select('id'));
    }

    /**
     * Category types are a staff record. A user does not open the type list.
     *
     * @return Builder<CategoryType>
     */
    public function visibleCategoryTypes(): Builder
    {
        if (! $this->isStaff()) {
            return CategoryType::query()->whereRaw('0 = 1');
        }

        return $this->assignableCategoryTypes();
    }

    /**
     * Categories follow the type that owns them.
     *
     * @return Builder<Category>
     */
    public function visibleCategories(): Builder
    {
        return Category::query()->whereIn(
            'category_type_id',
            $this->assignableCategoryTypes()->select('category_types.id'),
        );
    }

    /**
     * Media follows the website that owns it.
     *
     * Super-admin sees every file. An admin sees files of websites that
     * belong to their own company. A user sees files of assigned websites.
     *
     * @return Builder<Media>
     */
    public function visibleMedia(): Builder
    {
        $query = Media::query();

        if ($this->isSuperAdmin()) {
            return $query;
        }

        return $query->whereIn('website_id', $this->libraryWebsites()->select('id'));
    }

    /**
     * Websites whose media the actor may browse in the library.
     *
     * @return Builder<WebSite>
     */
    public function libraryWebsites(): Builder
    {
        if ($this->isSuperAdmin()) {
            return WebSite::query();
        }

        if ($this->hasRole(Role::Admin)) {
            return WebSite::query()->where('company_id', (int) $this->company_id);
        }

        return $this->visibleWebsites();
    }

    /**
     * Super-admin is outside the customer tenant and can see every record.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin);
    }

    /**
     * Staff accounts can open the application.
     */
    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::SuperAdmin, Role::Admin]);
    }

    /**
     * The account is suspended directly, or through its company or customer.
     */
    public function isSuspended(): bool
    {
        if ($this->suspended !== null) {
            return true;
        }

        $this->loadMissing('company.customer');

        return $this->company?->suspended !== null
            || $this->company?->customer?->suspended !== null;
    }
}
