<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Gestionar Mi Menú') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="bg-white dark:bg-gray-800 p-6 shadow sm:rounded-lg mb-6">
                <form action="{{ route('category.store') }}" method="POST" class="flex gap-4">
                    @csrf
                    <input type="text" name="name" placeholder="Ej: Hamburguesas" 
                           class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm" required>
                    <x-primary-button>
                        {{ __('Agregar Categoría') }}
                    </x-primary-button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse($categories as $category)
                    <div class="bg-white dark:bg-gray-800 p-6 shadow sm:rounded-lg">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200 border-b border-gray-700 pb-2">
                            {{ $category->name }}
                        </h3>
                        <p class="mt-4 text-gray-500 text-sm italic">Categoría vacía</p>
                    </div>
                @empty
                    <p class="text-gray-500">Aún no tienes categorías creadas.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>