<?php

namespace App\Policies;

use App\Models\CctvAnomalyReport;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class CctvAnomalyReportPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul cctv (anomali CCTV). */
    const MODULE = 'cctv';

    public function viewAny(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, CctvAnomalyReport $anomaly): bool
    {
        return $this->belongsToActiveRoom($user, $anomaly)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, CctvAnomalyReport $anomaly): bool
    {
        return $this->belongsToActiveRoom($user, $anomaly)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, CctvAnomalyReport $anomaly): bool
    {
        return $this->belongsToActiveRoom($user, $anomaly)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }

    public function export(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }
}
