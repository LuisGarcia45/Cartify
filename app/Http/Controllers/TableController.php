<?php

namespace App\Http\Controllers;

use App\Models\Table;
use DomainException;
use Illuminate\Http\Request;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


class TableController extends Controller
{
    /**
     * Mostrar todas las mesas del restaurante
     */
    public function index()
    {
        return view('tables.index');
    }

    /**
     * Mostrar formulario para crear mesa
     */
    public function create()
    {
        return view('tables.create');
    }

    /**
     * Guardar nueva mesa
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'number' => 'required|string|max:20',
            'capacity' => 'required|integer|min:1|max:20',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $restaurant = $user->restaurant;

        $maxTablesAllowed = $user->maxTablesAllowed();

        if ($maxTablesAllowed !== null && $restaurant->tables()->count() >= $maxTablesAllowed) {
            return back()->withErrors([
                'number' => 'Tu plan Basico permite hasta 10 mesas. Cambia a Profesional o Completo para seguir creando mesas.',
            ])->withInput();
        }

        // Verificar que no exista mesa con ese número
        $exists = $restaurant->tables()->where('number', $validated['number'])->exists();
        if ($exists) {
            return back()->withErrors(['number' => 'Ya existe una mesa con ese número'])->withInput();
        }

        $restaurant->tables()->create($validated);

        return redirect()->route('tables.index')
            ->with('success', 'Mesa creada exitosamente');
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(Table $table)
    {
        // Verificar autorización
        if ($table->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        return view('tables.edit', compact('table'));
    }

    /**
     * Actualizar mesa
     */
    public function update(Request $request, Table $table)
    {
        // Verificar autorización
        if ($table->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        $validated = $request->validate([
            'number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tables', 'number')
                    ->where(fn ($query) => $query->where('restaurant_id', $table->restaurant_id))
                    ->ignore($table->id),
            ],
            'capacity' => 'required|integer|min:1|max:20',
            'status' => ['required', Rule::in(Table::STATUSES)],
        ]);

        try {
            $table->updateManagementAttributes($validated);
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()])->withInput();
        }

        return redirect()->route('tables.index')
            ->with('success', 'Mesa actualizada exitosamente');
    }

    /**
     * Eliminar mesa
     */
    public function destroy(Table $table)
    {
        // Verificar autorización
        if ($table->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        // No permitir eliminar si tiene órdenes activas
        if ($table->currentOrder) {
            return back()->withErrors(['error' => 'No se puede eliminar una mesa con órdenes activas']);
        }

        $table->delete();

        return redirect()->route('tables.index')
            ->with('success', 'Mesa eliminada exitosamente');
    }

    /**
     * Descargar código QR de la mesa
     */
    public function downloadQR(Table $table)
    {
        // Verificar autorización
        if ($table->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        // URL que apuntará el QR (menú con identificador de mesa)
        $url = $table->publicMenuUrl();

        // Configuración del QR
        $options = new QROptions([
            'version'      => 5,
            'outputBase64' => false,
            'eccLevel'     => 'L',
            'scale'        => 10,
        ]);

        // Generar QR
        $qrcode = new QRCode($options);
        $qrImage = $qrcode->render($url);

        return response($qrImage)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="mesa-' . $table->number . '.png"');
    }

    /**
     * Ver QR en pantalla (para imprimir)
     */
    public function showQR(Table $table)
    {
        // Verificar autorización
        if ($table->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        // URL que apuntará el QR
        $url = $table->publicMenuUrl();

        // Configuración del QR
        $options = new QROptions([
            'version'      => 5,
            'outputBase64' => true, // Para mostrar en HTML
            'eccLevel'     => 'L',
            'scale'        => 10,
        ]);

        // Generar QR como base64
        $qrcode = new QRCode($options);
        $qrCodeBase64 = $qrcode->render($url);

        return view('tables.qr', compact('table', 'qrCodeBase64'));
    }

    /**
     * Descargar todos los QRs del restaurante en un ZIP
     */
    public function downloadAllQRs()
    {
        $restaurant = Auth::user()->restaurant;
        $tables = $restaurant->tables;
        $tempDirectory = storage_path('app/temp');

        if ($tables->isEmpty()) {
            return back()->withErrors(['error' => 'No hay mesas para generar QR']);
        }

        if (! class_exists(\ZipArchive::class)) {
            return back()->withErrors(['error' => 'La extension ZIP no esta disponible en el servidor.']);
        }

        $zip = new \ZipArchive();
        $zipFileName = $tempDirectory.'/'.Str::uuid()->toString().'-qr-mesas-' . $restaurant->slug . '.zip';

        // Crear directorio temporal si no existe
        if (! is_dir($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        if ($zip->open($zipFileName, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors(['error' => 'No se pudo crear el archivo ZIP']);
        }

        $options = new QROptions([
            'version'      => 5,
            'outputBase64' => false,
            'eccLevel'     => 'L',
            'scale'        => 10,
        ]);

        foreach ($tables as $table) {
            $qrcode = new QRCode($options);
            $qrImage = $qrcode->render($table->publicMenuUrl());

            $zip->addFromString('mesa-' . $table->number . '.png', $qrImage);
        }

        $zip->close();

        return response()->download($zipFileName, 'qr-mesas-' . $restaurant->slug . '.zip')->deleteFileAfterSend(true);
    }
}