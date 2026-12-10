<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardAdminController extends Controller
{
    public function index()
    {
        $riwayatPenjualan = DB::table('penjualan')
            ->leftJoin('pelanggan', 'penjualan.pelanggan_id', '=', 'pelanggan.id')
            ->select(
                'penjualan.*',
                'pelanggan.nama_pelanggan as nama_pelanggan' 
            )
            ->latest()
            ->take(10)
            ->get();

        $batchAktif = DB::table('batch')
            ->where('status', 'draft')
            ->orderBy('tanggal_produksi', 'asc')
            ->get();

        $riwayatBatch = DB::table('batch')
            ->where('status', 'selesai')
            ->orderBy('tanggal_produksi', 'desc')
            ->take(5)
            ->get();

        $semuaBatch = $batchAktif->concat($riwayatBatch);

        return view('admin.dashboard', compact('riwayatPenjualan', 'semuaBatch'));
    }
}
