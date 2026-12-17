<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetodeBayar extends Model
{
    /** Key filter dropdown: semua channel online VA BMI yang punya NOREFF */
    public const ONLINE_VA_BMI = 'online_va_bmi';

    /**
     * Opsi filter dropdown.
     * Urutan: Online VA BMI → Manual SALDO → Manual Cash → Manual BMI → dst
     */
    public static function attributes(): array
    {
        return [
            self::ONLINE_VA_BMI => 'Online VA BMI',
            '1140002' => 'Manual SALDO',
            '1140000' => 'Manual Cash',
            '1140001' => 'Manual BMI',
            '1140003' => 'Transfer Bank Lain',
            '1140004' => 'Transfer Bank BNI',
            '1140005' => 'Transfer Bank BRI',
            '1200001' => 'Loket Manual - Beasiswa',
            '1200002' => 'Loket Manual - Potongan',
        ];
    }

    /** Kode FIDBANK channel Online VA BMI */
    public static function onlineVaBmiCodes(): array
    {
        return ['1', '2', '3', '4', '5', '6'];
    }

    public static function isOnlineVaBmiFilter(mixed $val): bool
    {
        $v = trim((string) $val);

        // '6' = legacy ALL BMI
        return $v === self::ONLINE_VA_BMI || $v === '6' || strcasecmp($v, 'ALL BMI') === 0;
    }

    /**
     * Filter: semua channel BMI online yang punya NOREFF.
     */
    public static function applyOnlineVaBmiFilter(
        $query,
        string $fidbankColumn = 'scctbill.FIDBANK',
        string $noreffColumn = 'scctbill.NOREFF'
    ): void {
        $query->whereIn($fidbankColumn, self::onlineVaBmiCodes())
            ->whereNotNull($noreffColumn)
            ->whereRaw(
                "TRIM(CAST({$noreffColumn} AS CHAR)) NOT IN ('', '-')"
            );
    }

    /** Label tampilan per kode FIDBANK (kolom tabel) */
    public static function displayLabels(): array
    {
        return [
            '1' => 'Online VA BMI - ATM',
            '2' => 'Online VA BMI - Teller',
            '3' => 'Online VA BMI - IBANK',
            '4' => 'Online VA BMI - EDC',
            '5' => 'Online VA BMI - MOBILE',
            '6' => 'Online VA BMI',
            '1140002' => 'Manual SALDO',
            '1140000' => 'Manual Cash',
            '1140001' => 'Manual BMI',
            '1140003' => 'Transfer Bank Lain',
            '1140004' => 'Transfer Bank BNI',
            '1140005' => 'Transfer Bank BRI',
            '1200001' => 'Loket Manual - Beasiswa',
            '1200002' => 'Loket Manual - Potongan',
        ];
    }

    /** Tambah filter array untuk dropdown metode */
    public static function pushFilter(array &$filters, mixed $val, string $fidbankColumn = 'scctbill.FIDBANK'): void
    {
        if (self::isOnlineVaBmiFilter($val)) {
            $filters[] = [$fidbankColumn, 'online_va_bmi', self::onlineVaBmiCodes()];
            return;
        }

        if ($val === 'NULL') {
            $filters[] = [$fidbankColumn, '=', null];
            return;
        }

        if ($val === 'empty') {
            $filters[] = [$fidbankColumn, '=', ''];
            return;
        }

        $filters[] = [$fidbankColumn, 'like', (string) $val];
    }

    /**
     * Terapkan 1 entry filter. Return true jika sudah ditangani (online_va_bmi).
     */
    public static function applyFilterEntry($query, array $filter): bool
    {
        if (($filter[1] ?? null) !== 'online_va_bmi') {
            return false;
        }

        $fidbankColumn = (string) ($filter[0] ?? 'scctbill.FIDBANK');
        $noreffColumn = str_contains($fidbankColumn, '.')
            ? preg_replace('/FIDBANK$/i', 'NOREFF', $fidbankColumn)
            : 'NOREFF';

        self::applyOnlineVaBmiFilter($query, $fidbankColumn, $noreffColumn);

        return true;
    }
}
