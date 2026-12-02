<?php

namespace Modules\Acl\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class GuestCustomer extends Customer
{
    use HasFactory;

    protected $table = 'customers';

    /**
     * @deprecated Guest creation is disabled. Customers must sign up or log in.
     */
    public static function getOrCreateBySessionId(string $sessionId): self
    {
        throw new \Exception('Guest creation is disabled. Please sign up or log in.');
    }

    /**
     * @deprecated Use Customer model with is_guest = true instead
     */
    public function isGuest(): bool
    {
        return $this->is_guest === true;
    }

    /**
     * @deprecated Use Customer model with is_guest = true instead
     */
    public static function getBySessionId(string $sessionId): ?self
    {
        throw new \Exception('GuestCustomer::getBySessionId is deprecated. Use Sanctum token authentication instead.');
    }

    /**
     * Scope to get only guest customers
     */
    public function scopeGuests($query)
    {
        return $query->where('is_guest', true);
    }

    /**
     * Scope to get only authenticated customers
     */
    public function scopeAuthenticated($query)
    {
        return $query->where('is_guest', false);
    }
}
