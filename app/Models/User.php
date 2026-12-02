<?php

namespace App\Models;

use Modules\Core\Casts\DecodedText;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => DecodedText::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get all addresses for the user.
     */
    public function addresses()
    {
        return $this->morphMany(\Modules\Countries\Models\Address::class, 'addressable');
    }

    /**
     * Get the user's cart for a specific restaurant.
     */
    public function cart($restaurantId = null)
    {
        $query = $this->hasMany(\Modules\Cart\Models\Cart::class);
        
        if ($restaurantId) {
            $query->where('restaurant_id', $restaurantId);
        }
        
        return $query;
    }

    /**
     * Get all orders for the user.
     */
    public function orders()
    {
        return $this->hasMany(\Modules\Orders\Models\Order::class, 'customer_id')
            ->where('customer_type', self::class);
    }
}
