<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A period's question set, shown as "{year}-{sequence}" (e.g. 2026-1).
 * Questions are linked, not copied: one question can sit in several editions.
 */
class Edition extends Model
{
    protected $fillable = ['year', 'sequence', 'archived_at'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'sequence' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function getNameAttribute(): string
    {
        return $this->year.'-'.$this->sequence;
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'edition_question');
    }

    public function skbQuestions(): BelongsToMany
    {
        return $this->belongsToMany(SkbQuestion::class, 'edition_skb_question');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /** Newest period first. */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('year')->orderByDesc('sequence');
    }

    /** Find an edition by its "{year}-{sequence}" name, e.g. "2026-1". */
    public static function resolve(string $name): ?self
    {
        if (! preg_match('/^(\d{4})-(\d+)$/', trim($name), $match)) {
            return null;
        }

        return static::query()->where('year', (int) $match[1])->where('sequence', (int) $match[2])->first();
    }

    /** The edition new questions join: the newest one that is not archived. */
    public static function current(): ?self
    {
        return static::query()->active()->latestFirst()->first();
    }
}
