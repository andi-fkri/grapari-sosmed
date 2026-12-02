<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grapari extends Model
{
    protected $fillable = [
        'rank',
        'name',
        'short_name',
        'region',
        'address',
        'marketplace_1_name',
        'marketplace_1_posts',
        'marketplace_2_name',
        'marketplace_2_posts',
        'marketplace_3_name',
        'marketplace_3_posts',
        'total_contents',
        'likes',
        'comments',
        'direct_chats',
        'chart_likes',
        'chart_comments',
        'chart_direct_chats',
        'engagement_rate',
    ];

    public function contents(): HasMany
    {
        return $this->hasMany(SocialContent::class);
    }
}
