<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionsController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Primero debes configurar tu restaurante');
        }

        return view('promotions.index', compact('restaurant'));
    }
}