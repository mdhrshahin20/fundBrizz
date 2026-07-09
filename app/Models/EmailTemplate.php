<?php

namespace App\Models;

use App\Support\TenantEmailTemplates;
use Illuminate\Database\Eloquent\Model;

/**
 * A tenant's override of a transactional email template (subject/body/enabled)
 * keyed by a {@see TenantEmailTemplates} notification key. Lives in the tenant DB.
 *
 * @property int $id
 * @property string $key
 * @property string $subject
 * @property string $body
 * @property bool $enabled
 */
class EmailTemplate extends Model
{
    protected $fillable = ['key', 'subject', 'body', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    /**
     * The effective template for a key: the tenant's saved override, or the
     * registry default. Always returns a fully-populated shape.
     *
     * @return array{key: string, subject: string, body: string, enabled: bool}
     */
    public static function resolve(string $key): array
    {
        $default = TenantEmailTemplates::definition($key);
        $override = static::query()->where('key', $key)->first();

        return [
            'key' => $key,
            'subject' => $override->subject ?? ($default['subject'] ?? ''),
            'body' => $override->body ?? ($default['body'] ?? ''),
            'enabled' => $override ? $override->enabled : true,
        ];
    }
}
