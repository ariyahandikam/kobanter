<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'requires_attendance',
        'allow_self_registration',
        'required_document_types',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_attendance' => 'boolean',
            'allow_self_registration' => 'boolean',
            'required_document_types' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'user_category_id');
    }
}
