<?php

namespace App\Support;

use Illuminate\Validation\DatabasePresenceVerifier;

class BranchPresenceVerifier extends DatabasePresenceVerifier
{
    protected function table($table)
    {
        return BranchData::scope(parent::table($table), $table);
    }
}
