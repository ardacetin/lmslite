<?php

namespace App\Models;

use App\Enums\EmailTemplateKey;
use App\Support\EmailDefaults;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = ['key', 'enabled', 'subject', 'body', 'delay_days', 'max_sends'];

    protected function casts(): array
    {
        return ['key' => EmailTemplateKey::class, 'enabled' => 'boolean', 'delay_days' => 'integer', 'max_sends' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /** Templates are created on demand, so a link to one works before the email list was opened. */
    public function resolveRouteBinding($value, $field = null)
    {
        EmailDefaults::ensure();

        return parent::resolveRouteBinding($value, $field);
    }

    public function getRouteKey(): string
    {
        return $this->key->value;
    }
}
