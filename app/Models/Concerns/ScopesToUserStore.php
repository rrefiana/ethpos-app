<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait ScopesToUserStore
{
    protected static function bootScopesToUserStore(): void
    {
        static::addGlobalScope('user_store', function (Builder $builder): void {
            $user = auth()->user();

            // Admin dan manager pusat memiliki cakupan lintas toko.
            if (! $user || $user->isAdmin() || ($user->isManager() && $user->store_id === null)) {
                return;
            }

            // User non-admin yang belum ditetapkan ke toko tidak melihat data inventaris.
            if ($user->store_id === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            // Semua query model bertoko otomatis dibatasi ke cabang pengguna.
            $builder->where(
                $builder->getModel()->qualifyColumn('store_id'),
                $user->store_id
            );
        });
    }
}
