<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Linkxtr\FilamentLinks\Database\Factories\LinkClickFactory;
use Linkxtr\FilamentLinks\Enums\DeviceType;

/**
 * @property int $id
 * @property int $link_id
 * @property string $ip_hash
 * @property string|null $country_code
 * @property string|null $city
 * @property DeviceType $device_type
 * @property string|null $os
 * @property string|null $browser
 * @property string|null $referrer_domain
 * @property string|null $referrer_url
 * @property bool $is_robot
 * @property CarbonInterface $created_at
 * @property-read Link $link
 */
final class LinkClick extends Model
{
    /** @use HasFactory<LinkClickFactory> */
    use HasFactory;

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'link_id',
        'ip_hash',
        'country_code',
        'city',
        'device_type',
        'os',
        'browser',
        'referrer_domain',
        'referrer_url',
        'is_robot',
        'created_at',
    ];

    public function getTable(): string
    {
        /** @var string $tableName */
        $tableName = config('filament-links.table_names.link_clicks', 'link_clicks');

        return $tableName;
    }

    /**
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        /** @var class-string<Link> $linkModel */
        $linkModel = Link::class;

        return $this->belongsTo($linkModel, 'link_id');
    }

    protected static function newFactory(): LinkClickFactory
    {
        return LinkClickFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_id' => 'integer',
            'device_type' => DeviceType::class,
            'is_robot' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
