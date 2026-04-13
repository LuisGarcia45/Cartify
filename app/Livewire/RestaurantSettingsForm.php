<?php

namespace App\Livewire;

use App\Models\Restaurant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class RestaurantSettingsForm extends Component
{
    use WithFileUploads;

    private const NULLABLE_HEX_RULE = '/^$|^#[0-9A-Fa-f]{6}$/';

    public Restaurant $restaurant;
    public string $name = '';
    public string $slug = '';
    public string $whatsappNumber = '';
    public string $publicMenuHeaderBackground = Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND;
    public string $publicMenuMainBackground = Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND;
    public string $publicMenuHeroKicker = Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER;
    public string $publicMenuHeroTitle = Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE;
    public string $publicMenuHeroBody = Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY;
    public string $publicMenuHeroGradientFrom = Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM;
    public string $publicMenuHeroGradientVia = Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA;
    public string $publicMenuHeroGradientTo = Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO;
    public string $selectedAppearancePreset = '';
    public bool $removeLogo = false;
    public $logo;

    public function mount(Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant;
        $this->ensureActiveRestaurantContext();
        $this->name = $restaurant->name;
        $this->slug = $restaurant->slug;
        $this->whatsappNumber = $restaurant->whatsapp_number ?? '';
        $this->publicMenuHeaderBackground = $restaurant->resolved_public_menu_header_background;
        $this->publicMenuMainBackground = $restaurant->resolved_public_menu_main_background;
        $this->publicMenuHeroKicker = $restaurant->resolved_public_menu_hero_kicker;
        $this->publicMenuHeroTitle = $restaurant->resolved_public_menu_hero_title;
        $this->publicMenuHeroBody = $restaurant->resolved_public_menu_hero_body;
        $this->publicMenuHeroGradientFrom = $restaurant->resolved_public_menu_hero_gradient_from;
        $this->publicMenuHeroGradientVia = $restaurant->resolved_public_menu_hero_gradient_via;
        $this->publicMenuHeroGradientTo = $restaurant->resolved_public_menu_hero_gradient_to;
        $this->selectedAppearancePreset = $this->resolveCurrentAppearancePresetKey();
    }

    public function save()
    {
        $this->ensureActiveRestaurantContext();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('restaurants', 'slug')->ignore($this->restaurant->id),
            ],
            'whatsappNumber' => ['nullable', 'string', 'max:50'],
            'publicMenuHeaderBackground' => ['nullable', 'string', 'regex:' . self::NULLABLE_HEX_RULE],
            'publicMenuMainBackground' => ['nullable', 'string', 'regex:' . self::NULLABLE_HEX_RULE],
            'publicMenuHeroKicker' => ['nullable', 'string', 'max:80'],
            'publicMenuHeroTitle' => ['nullable', 'string', 'max:180'],
            'publicMenuHeroBody' => ['nullable', 'string', 'max:320'],
            'publicMenuHeroGradientFrom' => ['nullable', 'string', 'regex:' . self::NULLABLE_HEX_RULE],
            'publicMenuHeroGradientVia' => ['nullable', 'string', 'regex:' . self::NULLABLE_HEX_RULE],
            'publicMenuHeroGradientTo' => ['nullable', 'string', 'regex:' . self::NULLABLE_HEX_RULE],
            'logo' => ['nullable', 'image', 'max:2048'],
            'removeLogo' => ['boolean'],
        ]);

        $data = [
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'whatsapp_number' => $validated['whatsappNumber'] !== '' ? $validated['whatsappNumber'] : null,
            'public_menu_header_background' => Restaurant::normalizeHexColor($validated['publicMenuHeaderBackground'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND),
            'public_menu_main_background' => Restaurant::normalizeHexColor($validated['publicMenuMainBackground'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND),
            'public_menu_hero_kicker' => $this->normalizeOptionalText($validated['publicMenuHeroKicker'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER),
            'public_menu_hero_title' => $this->normalizeOptionalText($validated['publicMenuHeroTitle'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE),
            'public_menu_hero_body' => $this->normalizeOptionalText($validated['publicMenuHeroBody'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY),
            'public_menu_hero_gradient_from' => Restaurant::normalizeHexColor($validated['publicMenuHeroGradientFrom'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM),
            'public_menu_hero_gradient_via' => Restaurant::normalizeHexColor($validated['publicMenuHeroGradientVia'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA),
            'public_menu_hero_gradient_to' => Restaurant::normalizeHexColor($validated['publicMenuHeroGradientTo'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO),
        ];

        if ($validated['removeLogo'] && $this->restaurant->logo) {
            Storage::disk('public')->delete($this->restaurant->logo);
            $data['logo'] = null;
        }

        if ($this->logo) {
            if ($this->restaurant->logo) {
                Storage::disk('public')->delete($this->restaurant->logo);
            }

            $data['logo'] = $this->logo->store('restaurants', 'public');
        }

        $this->restaurant->update($data);
        $this->restaurant->refresh();
        $this->slug = $this->restaurant->slug;
        $this->name = $this->restaurant->name;
        $this->whatsappNumber = $this->restaurant->whatsapp_number ?? '';
        $this->publicMenuHeaderBackground = $this->restaurant->resolved_public_menu_header_background;
        $this->publicMenuMainBackground = $this->restaurant->resolved_public_menu_main_background;
        $this->publicMenuHeroKicker = $this->restaurant->resolved_public_menu_hero_kicker;
        $this->publicMenuHeroTitle = $this->restaurant->resolved_public_menu_hero_title;
        $this->publicMenuHeroBody = $this->restaurant->resolved_public_menu_hero_body;
        $this->publicMenuHeroGradientFrom = $this->restaurant->resolved_public_menu_hero_gradient_from;
        $this->publicMenuHeroGradientVia = $this->restaurant->resolved_public_menu_hero_gradient_via;
        $this->publicMenuHeroGradientTo = $this->restaurant->resolved_public_menu_hero_gradient_to;
        $this->removeLogo = false;
        $this->logo = null;

        $this->dispatch('notify', type: 'success', message: 'Datos del restaurante actualizados.');
    }

    public function resetPublicMenuAppearance(): void
    {
        $this->publicMenuHeaderBackground = Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND;
        $this->publicMenuMainBackground = Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND;
        $this->publicMenuHeroKicker = Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER;
        $this->publicMenuHeroTitle = Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE;
        $this->publicMenuHeroBody = Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY;
        $this->publicMenuHeroGradientFrom = Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM;
        $this->publicMenuHeroGradientVia = Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA;
        $this->publicMenuHeroGradientTo = Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO;
        $this->selectedAppearancePreset = '';
        $this->resetValidation([
            'publicMenuHeaderBackground',
            'publicMenuMainBackground',
            'publicMenuHeroKicker',
            'publicMenuHeroTitle',
            'publicMenuHeroBody',
            'publicMenuHeroGradientFrom',
            'publicMenuHeroGradientVia',
            'publicMenuHeroGradientTo',
        ]);

        $this->dispatch('appearance-preset-applied');
    }

    public function updatedSelectedAppearancePreset(string $presetKey): void
    {
        $this->applyAppearancePresetValues($presetKey);
    }

    public function applyPublicMenuAppearancePreset(string $presetKey): void
    {
        $this->selectedAppearancePreset = $presetKey;
        $this->applyAppearancePresetValues($presetKey);
    }

    private function applyAppearancePresetValues(string $presetKey): void
    {
        $preset = Restaurant::PUBLIC_MENU_APPEARANCE_PRESETS[$presetKey] ?? null;

        if (! $preset) {
            return;
        }

        $this->publicMenuHeaderBackground = $preset['header'];
        $this->publicMenuMainBackground = $preset['main'];
        $this->publicMenuHeroKicker = $preset['hero_kicker'] ?? Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER;
        $this->publicMenuHeroTitle = $preset['hero_title'] ?? Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE;
        $this->publicMenuHeroBody = $preset['hero_body'] ?? Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY;
        $this->publicMenuHeroGradientFrom = $preset['hero_gradient_from'] ?? Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM;
        $this->publicMenuHeroGradientVia = $preset['hero_gradient_via'] ?? Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA;
        $this->publicMenuHeroGradientTo = $preset['hero_gradient_to'] ?? Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO;
        $this->resetValidation([
            'publicMenuHeaderBackground',
            'publicMenuMainBackground',
            'publicMenuHeroKicker',
            'publicMenuHeroTitle',
            'publicMenuHeroBody',
            'publicMenuHeroGradientFrom',
            'publicMenuHeroGradientVia',
            'publicMenuHeroGradientTo',
        ]);
    }

    private function resolveCurrentAppearancePresetKey(): string
    {
        foreach (Restaurant::PUBLIC_MENU_APPEARANCE_PRESETS as $presetKey => $preset) {
            if (
                strcasecmp($this->publicMenuHeaderBackground, $preset['header']) === 0
                && strcasecmp($this->publicMenuMainBackground, $preset['main']) === 0
                && strcasecmp($this->publicMenuHeroGradientFrom, $preset['hero_gradient_from'] ?? '') === 0
                && strcasecmp($this->publicMenuHeroGradientVia, $preset['hero_gradient_via'] ?? '') === 0
                && strcasecmp($this->publicMenuHeroGradientTo, $preset['hero_gradient_to'] ?? '') === 0
            ) {
                return $presetKey;
            }
        }

        return '';
    }

    private function ensureActiveRestaurantContext(): Restaurant
    {
        $activeRestaurantId = Auth::user()?->restaurant?->id;

        abort_if(! $activeRestaurantId || (int) $activeRestaurantId !== (int) $this->restaurant->id, 404);

        $restaurant = Restaurant::query()->whereKey($this->restaurant->id)->first();

        abort_if(! $restaurant, 404);

        $this->restaurant = $restaurant;

        return $this->restaurant;
    }

    private function normalizeOptionalText(?string $value, string $default): string
    {
        $normalized = is_string($value) ? trim($value) : '';

        return $normalized !== '' ? $normalized : $default;
    }

    public function render()
    {
        $appearancePresets = collect(Restaurant::PUBLIC_MENU_APPEARANCE_PRESETS)
            ->groupBy('group', true)
            ->map(fn ($group) => $group->all())
            ->all();

        return view('livewire.restaurant-settings-form', [
            'appearancePresets' => $appearancePresets,
        ]);
    }
}