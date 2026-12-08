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

    /** VA SPP MTs */
    public const VA_SPP_MTS = '751023';

    /** VA SPP MA */
    public const VA_SPP_MA = '797763';

    /** VA Saku (sama untuk semua unit) */
    public const VA_SAKU = '751024';

    /**
     * Prefix VA SPP:
     * - MA / CODE01 63 → 797763
     * - MTs / CODE01 23 → 751023
     */
    public static function vaSppPrefix(mixed $code01OrUnit = null): string
    {
        $raw = strtolower(trim((string) $code01OrUnit));
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if ($digits === '63' || $raw === 'ma') {
            return self::VA_SPP_MA;
        }

        if ($digits === '23' || $raw === 'mts') {
            return self::VA_SPP_MTS;
        }

        return self::VA_SPP_MTS;
    }

    public static function showVAMTS($nis): string
    {
        return self::formatVA(self::VA_SPP_MTS, $nis);
    }

    public static function showVAMA($nis): string
    {
        return self::formatVA(self::VA_SPP_MA, $nis);
    }

    public static function showVASpp($nis, mixed $code01OrUnit = null): string
    {
        return self::formatVA(self::vaSppPrefix($code01OrUnit), $nis);
    }

    public static function showVASaku($nis): string
    {
        return self::formatVA(self::VA_SAKU, $nis);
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
