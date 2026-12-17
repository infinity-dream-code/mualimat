<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class scctbill extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = "scctbill";

    protected $primaryKey = "AA";

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        "CUSTID",
        "BILLCD",
        "BILLAC",
        "BILLNM",
        "BILLAM",
        "FLPART",
        "PAIDST",
        "PAIDDT",
        "NOREFF",
        "FSTSBolehBayar",
        "FUrutan",
        "FTGLTagihan",
        "FIDBANK",
        "FRecID",
        "AA",
        "BTA",
        "BILLTOT",
        "TRANSNO",
        "BAYAR",
    ];

    // Urutan filter: Online VA BMI → Saldo → Cash → Manual BMI → dst
    public array $metodeBayar = [
        "online_va_bmi" => "Online VA BMI",
        "1140002" => "Manual SALDO",
        "1140000" => "Manual Cash",
        "1140001" => "Manual BMI",
        "1140003" => "Transfer Bank Lain",
        "1140004" => "INFAQ",
        "1140005" => "Transfer Bank BRI",
        "1200001" => "Loket Manual - Beasiswa",
        "1200002" => "Loket Manual - Potongan",
        null => "Nomor VA",
        "" => "Nomor VA",
    ];
}
