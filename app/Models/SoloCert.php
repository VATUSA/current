<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SoloCert extends Model {
    protected $table = 'solo_certs';

    /** Minimum number of position columns shown in grouped listings (DP002 allows up to 3). */
    public const MIN_POSITION_COLUMNS = 3;

    public function user() {
        return $this->belongsTo(User::class, 'cid', 'cid');
    }

    /**
     * Active solo certs grouped into one entry per controller.
     *
     * Each entry is an object with `cid`, `user` (nullable) and `certs`
     * (that controller's active certs, ordered by position).
     */
    public static function activeByController(): Collection {
        return static::with('user')
            ->where('expires', '>=', \DB::raw('CURDATE()'))
            ->orderBy('position')
            ->get()
            ->groupBy('cid')
            ->map(fn (Collection $certs, $cid) => (object) [
                'cid'   => $cid,
                'user'  => $certs->first()->user,
                'certs' => $certs->values(),
            ])
            ->sortBy(fn ($c) => $c->user ? $c->user->lname . ' ' . $c->user->fname : '')
            ->values();
    }

    /** Number of position columns needed to render the grouped listing. */
    public static function positionColumns(Collection $controllers): int {
        return max(self::MIN_POSITION_COLUMNS, (int) $controllers->max(fn ($c) => $c->certs->count()));
    }
}
