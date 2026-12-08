<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class scctcust extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = 'scctcust';

    protected $primaryKey = 'CUSTID';

    public $timestamps = false;

    public $incrementing = false;

    /**
     * Prefix VA SPP dari CODE01 (mst_sekolah): MTs=23 → 751023, MA=63 → 751063.
     */
    public static function vaSppPrefix(mixed $code01OrUnit = null): string
    {
        $raw = strtolower(trim((string) $code01OrUnit));
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if ($digits === '63' || $raw === 'ma') {
            return '751063';
        }

        if ($digits === '23' || $raw === 'mts') {
            return '751023';
        }

        // CODE01 2 digit lain: 7510 + CODE01
        if (strlen($digits) === 2) {
            return '7510' . $digits;
        }

        return '751023';
    }

    public static function showVAMTS($nis): string
    {
        return self::formatVA('751023', $nis);
    }

    public static function showVAMA($nis): string
    {
        return self::formatVA('751063', $nis);
    }

    public static function showVASpp($nis, mixed $code01OrUnit = null): string
    {
        return self::formatVA(self::vaSppPrefix($code01OrUnit), $nis);
    }

    public static function showVASaku($nis): string
    {
        return self::formatVA('751024', $nis);
    }

    public static function showVA($nis, mixed $code01OrUnit = null): string
    {
        return self::showVASpp($nis, $code01OrUnit);
    }

    public static function formatVA(string $prefix, mixed $nis): string
    {
        $digits = preg_replace('/\D/', '', (string) $nis);
        if ($digits === '' || $digits === '-') {
            return '';
        }

        return $prefix . str_pad($digits, 10, '0', STR_PAD_LEFT);
    }

    public static function nextCustId(): int
    {
        $max = self::query()->max('CUSTID');

        return ((int) $max) + 1;
    }

    protected $guarded = [];
}
