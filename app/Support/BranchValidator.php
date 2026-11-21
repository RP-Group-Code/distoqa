<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Validator;

class BranchValidator extends Validator
{
    protected function getExistCount($connection, $table, $column, $value, $parameters)
    {
        return $this->withBranchPresence(fn () => parent::getExistCount($connection, $table, $column, $value, $parameters));
    }

    public function validateUnique($attribute, $value, $parameters)
    {
        [, $table] = $this->parseTable($parameters[0] ?? '');

        return isset(BranchData::MASTER_UNIQUES[$table])
            ? $this->withBranchPresence(fn () => parent::validateUnique($attribute, $value, $parameters))
            : parent::validateUnique($attribute, $value, $parameters);
    }

    private function withBranchPresence(Closure $validate)
    {
        $original = $this->presenceVerifier;
        $this->setPresenceVerifier(new BranchPresenceVerifier(app('db')));

        try {
            return $validate();
        } finally {
            $this->setPresenceVerifier($original);
        }
    }
}
