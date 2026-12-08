<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'appearance' => ['sometimes', 'required', 'array'],
            'appearance.color' => ['sometimes', 'required', 'string', Rule::in(UserSetting::COLORS)],
            'appearance.surface' => ['sometimes', 'nullable', 'string', Rule::in(UserSetting::SURFACES)],
            'appearance.preset' => ['sometimes', 'required', 'string', Rule::in(UserSetting::PRESETS)],
            'appearance.menu_mode' => ['sometimes', 'required', 'string', Rule::in(UserSetting::MENU_MODES)],
            'appearance.dark_light' => ['sometimes', 'required', 'string', Rule::in(UserSetting::SCHEMES)],
            'lang' => ['sometimes', 'required', 'string', Rule::in(UserSetting::LOCALES)],
        ]);

        $setting = $this->setting($request);
        $changes = Arr::except($data, ['appearance']);

        if (isset($data['appearance'])) {
            $changes['appearance'] = array_merge(
                UserSetting::DEFAULT_APPEARANCE,
                $setting->appearance ?? [],
                Arr::only($data['appearance'], ['color', 'surface', 'preset', 'menu_mode', 'dark_light']),
            );
        }

        $setting->update($changes);

        return response()->json([
            'settings' => $this->payload($setting),
        ]);
    }

    public function avatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ]);

        $user = $this->account($request);
        $setting = $this->setting($request);

        if ($setting->avatar) {
            Storage::disk('public')->delete($setting->avatar);
        }

        $path = $request->file('avatar')->store('avatars/'.$user->id, 'public');
        $setting->update(['avatar' => $path]);

        return response()->json([
            'settings' => $this->payload($setting),
        ]);
    }

    private function setting(Request $request): UserSetting
    {
        return $this->account($request)->setting()->firstOrCreate([], [
            'appearance' => UserSetting::DEFAULT_APPEARANCE,
            'lang' => 'en',
        ]);
    }

    private function account(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /**
     * @return array{appearance: array{color: string, surface: string|null, preset: string, menu_mode: string, dark_light: string}, lang: string, avatar_url: string|null}
     */
    private function payload(UserSetting $setting): array
    {
        return $setting->toSettingsArray();
    }
}
