<?php

namespace App\Models;

use App\Events\EmployeeUpdated;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Employee extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'address',
        'contact_number',
        'role',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()        // always log all fillable fields — ensures delete has full attributes
            ->dontSubmitEmptyLogs()
            ->useLogName('employee')
            ->setDescriptionForEvent(fn (string $event) => "Employee {$event}");
    }

    protected static function booted(): void
    {
        static::created(function (Employee $employee) {
            Cache::tags(['employees'])->flush();
            EmployeeUpdated::dispatch('created', $employee);
        });

        static::updated(function (Employee $employee) {
            Cache::tags(['employees'])->flush();
            EmployeeUpdated::dispatch('updated', $employee);
        });

        static::deleted(function (Employee $employee) {
            Cache::tags(['employees'])->flush();
            EmployeeUpdated::dispatch('deleted', $employee);
        });
    }
}
