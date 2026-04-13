<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Orden {{ $order->order_number }}
        </h2>
    </x-slot>

    <livewire:order-detail :order-id="$order->id" :surface="auth()->user()?->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_KITCHEN) && ! auth()->user()?->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER]) ? 'kitchen' : 'orders'" />
</x-app-layout>