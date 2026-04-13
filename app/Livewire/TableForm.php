<?php

namespace App\Livewire;

use App\Models\Table;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class TableForm extends Component
{
    public ?Table $table = null;
    public string $number = '';
    public int|string $capacity = 4;
    public string $status = 'available';

    public function mount($table = null): void
    {
        if ($table instanceof Table && $table->restaurant_id !== Auth::user()->restaurant?->id) {
            abort(403);
        }

        $this->table = $table instanceof Table ? $table : null;

        if ($this->table) {
            $this->number = $this->table->number;
            $this->capacity = $this->table->capacity;
            $this->status = $this->table->status;
        }
    }

    public function save()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $restaurant = $user->restaurant;

        $validated = $this->validate([
            'number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tables', 'number')
                    ->where(fn ($query) => $query->where('restaurant_id', $restaurant->id))
                    ->ignore($this->table?->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'status' => ['required', Rule::in(Table::STATUSES)],
        ]);

        if (! $this->table) {
            $maxTablesAllowed = $user->maxTablesAllowed();

            if ($maxTablesAllowed !== null && $restaurant->tables()->count() >= $maxTablesAllowed) {
                $this->addError('number', 'Tu plan Basico permite hasta 10 mesas. Cambia a Profesional o Completo para seguir creando mesas.');

                return null;
            }

            $restaurant->tables()->create([
                'number' => $validated['number'],
                'capacity' => $validated['capacity'],
                'status' => 'available',
            ]);

            session()->flash('success', 'Mesa creada exitosamente');

            return $this->redirectRoute('tables.index');
        }

        if ($this->table->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        try {
            $this->table->updateManagementAttributes($validated);
        } catch (DomainException $e) {
            $this->addError('status', $e->getMessage());

            return null;
        }

        session()->flash('success', 'Mesa actualizada exitosamente');

        return $this->redirectRoute('tables.index');
    }

    public function render()
    {
        return view('livewire.table-form');
    }
}