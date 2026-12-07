<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class DashboardWidgetSetting extends Model
{
    protected $fillable = ['role_id', 'widget_key', 'is_visible'];

    protected $casts = [
        'is_visible' => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}