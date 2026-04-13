<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No hay un restaurante asociado a tu cuenta.');
        }

        return view('restaurant.edit', compact('restaurant'));
    }

    public function update(Request $request): RedirectResponse
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No hay un restaurante asociado a tu cuenta.');
        }

        $request->merge([
            'slug' => Str::slug($request->string('slug')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('restaurants', 'slug')->ignore($restaurant->id),
            ],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'public_menu_header_background' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_menu_main_background' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_menu_hero_kicker' => ['nullable', 'string', 'max:80'],
            'public_menu_hero_title' => ['nullable', 'string', 'max:180'],
            'public_menu_hero_body' => ['nullable', 'string', 'max:320'],
            'public_menu_hero_gradient_from' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_menu_hero_gradient_via' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_menu_hero_gradient_to' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
        ]);

        $data = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'whatsapp_number' => $validated['whatsapp_number'] ?: null,
            'public_menu_header_background' => Restaurant::normalizeHexColor($validated['public_menu_header_background'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND),
            'public_menu_main_background' => Restaurant::normalizeHexColor($validated['public_menu_main_background'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND),
            'public_menu_hero_kicker' => trim($validated['public_menu_hero_kicker'] ?? '') ?: Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER,
            'public_menu_hero_title' => trim($validated['public_menu_hero_title'] ?? '') ?: Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE,
            'public_menu_hero_body' => trim($validated['public_menu_hero_body'] ?? '') ?: Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY,
            'public_menu_hero_gradient_from' => Restaurant::normalizeHexColor($validated['public_menu_hero_gradient_from'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM),
            'public_menu_hero_gradient_via' => Restaurant::normalizeHexColor($validated['public_menu_hero_gradient_via'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA),
            'public_menu_hero_gradient_to' => Restaurant::normalizeHexColor($validated['public_menu_hero_gradient_to'] ?? null, Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO),
        ];

        if ($request->boolean('remove_logo') && $restaurant->logo) {
            Storage::disk('public')->delete($restaurant->logo);
            $data['logo'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($restaurant->logo) {
                Storage::disk('public')->delete($restaurant->logo);
            }
            $data['logo'] = $request->file('logo')->store('restaurants', 'public');
        }

        $restaurant->update($data);

        return redirect()
            ->route('restaurant.edit')
            ->with('success', 'Datos del restaurante actualizados.');
    }

    public function showQR(Request $request): View|RedirectResponse
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No hay un restaurante asociado a tu cuenta.');
        }

        return view('restaurant.qr', [
            'restaurant' => $restaurant,
            'qrCodeBase64' => $this->generatePublicMenuQrCode($restaurant, true),
        ]);
    }

    public function downloadQR(Request $request): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No hay un restaurante asociado a tu cuenta.');
        }

        $qrImage = $this->generatePublicMenuQrCode($restaurant, false);

        return response($qrImage)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="menu-' . $restaurant->slug . '.png"');
    }

    private function generatePublicMenuQrCode(Restaurant $restaurant, bool $outputBase64): string
    {
        $options = new QROptions([
            'version' => 5,
            'outputBase64' => $outputBase64,
            'eccLevel' => 'L',
            'scale' => 10,
        ]);

        return (new QRCode($options))->render(
            route('public.menu', ['restaurant' => $restaurant->slug])
        );
    }
}
