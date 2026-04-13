<?php
 
namespace App\Listeners;
 
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
 
class CreateRestaurantForNewUser
{
    /**
     * Handle the event.
     */
    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        if ($user->isAdmin()) {
            return;
        }
 
        Restaurant::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'Mi Restaurante',
                'slug' => 'restaurante-'.$user->id,
                'whatsapp_number' => null,
                'logo' => null,
            ],
        );
    }
}