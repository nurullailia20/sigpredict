<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kunjungan extends Model
{
    protected $table = 'kunjungan';
    // Menonaktifkan timestamps (created_at dan updated_at) 
    public $timestamps = false;
    
    protected $fillable = ['provinsi', 'tahun', 'bulan', 'kunjungan'];
}
