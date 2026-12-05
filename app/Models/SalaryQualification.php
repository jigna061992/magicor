<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A salary a member has reached once. It is kept.
 */
class SalaryQualification extends Model
{
    protected $fillable = ['user_id', 'salary_no', 'qualified_at'];

    protected function casts(): array
    {
        return ['salary_no' => 'integer', 'qualified_at' => 'datetime'];
    }
}
