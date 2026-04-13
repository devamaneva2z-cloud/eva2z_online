<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Geofence extends Model
{
    use HasFactory;


    protected $table = 'geo_fence';
    protected $fillable = ['device_id', 'name', 'latitude', 'longitude', 'radius', 'coordinates_json', 'created_at', 'updated_at'];

    public static function pointIsInside(float $lat, float $lng): bool
    {
        // 1) load all fence records
        $fences = self::all(['id', 'coordinates_json']);

        foreach ($fences as $f) {
            // decode JSON; skip if missing or invalid
            $coords = json_decode($f->coordinates_json, true);
            if (! is_array($coords) || count($coords) === 0) {
                continue;
            }

            if (self::isPointInPolygon($lat, $lng, $coords)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ray-casting algorithm; $poly is array of ['lat'=>..,'lng'=>..].
     */
    protected static function isPointInPolygon(float $lat, float $lng, array $poly): bool
    {
        $inside = false;
        $n = count($poly);

        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $poly[$i]['lat'];
            $yi = $poly[$i]['lng'];
            $xj = $poly[$j]['lat'];
            $yj = $poly[$j]['lng'];

            $intersect = ((($yi > $lng) !== ($yj > $lng)) &&
                ($lat < ($xj - $xi) * ($lng - $yi) / ($yj - $yi) + $xi));
            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
