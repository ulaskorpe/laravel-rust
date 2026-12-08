<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'appearance', 'avatar', 'lang'])]
class UserSetting extends Model
{
    /**
     * @var list<string>
     */
    public const COLORS = [
        'noir',
        'emerald',
        'green',
        'lime',
        'orange',
        'amber',
        'yellow',
        'teal',
        'cyan',
        'sky',
        'blue',
        'indigo',
        'violet',
        'purple',
        'fuchsia',
        'pink',
        'rose',
    ];

    /**
     * @var list<string>
     */
    public const SURFACES = [
        'slate',
        'gray',
        'zinc',
        'neutral',
        'stone',
        'soho',
        'viva',
        'ocean',
    ];

    /**
     * @var list<string>
     */
    public const PRESETS = ['Aura', 'Lara', 'Nora'];

    /**
     * @var list<string>
     */
    public const MENU_MODES = ['static', 'overlay'];

    /**
     * @var list<string>
     */
    public const SCHEMES = ['light', 'dark'];

    /**
     * @var list<string>
     */
    public const LOCALES = ['en', 'tr'];

    /**
     * @var array{color: string, surface: null, preset: string, menu_mode: string, dark_light: string}
     */
    public const DEFAULT_APPEARANCE = [
        'color' => 'emerald',
        'surface' => null,
        'preset' => 'Aura',
        'menu_mode' => 'static',
        'dark_light' => 'light',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appearance' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function avatarUrl(): ?string
    {
        if ($this->avatar === null || $this->avatar === '') {
            return null;
        }

        return '/storage/'.$this->avatar;
    }

    /**
     * @return array{appearance: array{color: string, surface: string|null, preset: string, menu_mode: string, dark_light: string}, lang: string, avatar_url: string|null}
     */
    public function toSettingsArray(): array
    {
        return [
            'appearance' => array_merge(self::DEFAULT_APPEARANCE, $this->appearance ?? []),
            'lang' => $this->lang,
            'avatar_url' => $this->avatarUrl(),
        ];
    }
}
