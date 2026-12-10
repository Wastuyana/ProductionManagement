<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BatchProduksiSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('batch')->truncate();
        DB::table('batch_bahan')->truncate();
        DB::table('batch_hasil')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $now = Carbon::now();
        $bulanBerjalan = (int) $now->format('n');

        $produkMap = DB::table('produk')->pluck('id', 'kode_produk')->toArray();
        $userId = DB::table('users')->first()->id ?? 1;

        // --- AMBIL DATA PENJUALAN RIIL SEBAGAI ACUAN BOBOT PRODUKSI ---
        $totalPenjualanProduk = DB::table('detail_penjualan')
            ->select('produk_id', DB::raw('SUM(jumlah_produk) as total_terjual'))
            ->groupBy('produk_id')
            ->pluck('total_terjual', 'produk_id')
            ->toArray();

        // Ambil data harga sekaligus satuan master untuk pengkondisian skala
        $bahanBakuMaster = DB::table('bahan_baku')->get(['id', 'harga_satuan', 'satuan'])->keyBy('id')->toArray();

        // Mengelompokkan seluruh 21 varian ke dalam 3 kluster produksi agar sebaran logis
        $klusterA = ['PCR-OR', 'PCR-CK', 'PCR-MB', 'PCR-GR', 'PCR-TL', 'PCM-CK', 'PCM-MB'];
        $klusterB = ['BP-OR500', 'BP-CK500', 'BP-MB500', 'BP-GR500', 'BP-TL500', 'BP-OR250', 'BP-CK250'];
        $klusterC = ['BP-MB250', 'BP-GR250', 'BP-TL250', 'CBF-TPL', 'CBF-BIG', 'BCJ-CK', 'BCJ-TR'];

        $semuaProduk = array_keys($produkMap);

        // Template profil batch per bulan (offset -3 sampai 0 dari bulan saat ini)
        // Hari disesuaikan aman (maksimal tanggal 27) agar valid untuk semua bulan
        $profilBulanan = [
            -3 => [
                ['hari' => 2,  'tk' => 450000, 'varian' => $klusterA,    'qty' => 150],
                ['hari' => 6,  'tk' => 400000, 'varian' => $klusterB,    'qty' => 180],
                ['hari' => 9,  'tk' => 420000, 'varian' => $klusterC,    'qty' => 150],
                ['hari' => 13, 'tk' => 450000, 'varian' => $klusterA,    'qty' => 120],
                ['hari' => 17, 'tk' => 390000, 'varian' => $klusterB,    'qty' => 140],
                ['hari' => 20, 'tk' => 410000, 'varian' => $klusterC,    'qty' => 260],
                ['hari' => 24, 'tk' => 500000, 'varian' => $klusterA,    'qty' => 160],
            ],
            -2 => [
                ['hari' => 2,  'tk' => 450000, 'varian' => $klusterA,    'qty' => 350],
                ['hari' => 6,  'tk' => 400000, 'varian' => $klusterB,    'qty' => 280],
                ['hari' => 9,  'tk' => 420000, 'varian' => $klusterC,    'qty' => 250],
                ['hari' => 13, 'tk' => 450000, 'varian' => $klusterA,    'qty' => 320],
                ['hari' => 17, 'tk' => 390000, 'varian' => $klusterB,    'qty' => 240],
                ['hari' => 20, 'tk' => 410000, 'varian' => $klusterC,    'qty' => 260],
                ['hari' => 24, 'tk' => 500000, 'varian' => $klusterA,    'qty' => 360],
            ],
            -1 => [
                ['hari' => 2,  'tk' => 520000, 'varian' => $semuaProduk, 'qty' => 450],
                ['hari' => 5,  'tk' => 480000, 'varian' => $klusterB,    'qty' => 320],
                ['hari' => 9,  'tk' => 490000, 'varian' => $klusterC,    'qty' => 300],
                ['hari' => 13, 'tk' => 550000, 'varian' => $semuaProduk, 'qty' => 480],
                ['hari' => 16, 'tk' => 500000, 'varian' => $klusterA,    'qty' => 360],
                ['hari' => 20, 'tk' => 470000, 'varian' => $klusterB,    'qty' => 310],
                ['hari' => 24, 'tk' => 540000, 'varian' => $klusterC,    'qty' => 340],
            ],
            0 => [
                ['hari' => 2,  'tk' => 480000, 'varian' => $klusterA,    'qty' => 400],
                ['hari' => 6,  'tk' => 500000, 'varian' => $klusterB,    'qty' => 280],
                ['hari' => 10, 'tk' => 460000, 'varian' => $klusterC,    'qty' => 300],
                ['hari' => 14, 'tk' => 520000, 'varian' => $klusterA,    'qty' => 350],
                ['hari' => 18, 'tk' => 490000, 'varian' => $klusterB,    'qty' => 270],
            ],
        ];

        $jadwalProduksi = [];
        $counterPerTanggal = [];

        foreach ($profilBulanan as $offsetBulan => $daftarBatch) {
            $basisBulan = (clone $now)->startOfMonth()->addMonths($offsetBulan);
            $maxHariBulanIni = $basisBulan->daysInMonth;

            foreach ($daftarBatch as $item) {
                $hariAman = min($item['hari'], $maxHariBulanIni);
                $tanggalBatch = $basisBulan->copy()->day($hariAman)->format('Y-m-d');
                $ymd = Carbon::parse($tanggalBatch)->format('Ymd');

                $counterPerTanggal[$tanggalBatch] = ($counterPerTanggal[$tanggalBatch] ?? 0) + 1;
                $urutan = str_pad($counterPerTanggal[$tanggalBatch], 2, '0', STR_PAD_LEFT);

                $jadwalProduksi[] = [
                    'tanggal' => $tanggalBatch,
                    'nomor'   => "B-{$ymd}-{$urutan}",
                    'tk'      => $item['tk'],
                    'varian'  => $item['varian'],
                    'qty'     => $item['qty'],
                ];
            }
        }

        foreach ($jadwalProduksi as $j) {
            $overhead = round($j['tk'] * 0.10);
            $jumlahVarianInBatch = count($j['varian']);

            // 1. Hitung total akumulasi bobot penjualan khusus untuk varian yang ada di batch ini
            $totalBobotPenjualanBatch = 0;
            foreach ($j['varian'] as $kodeProduk) {
                $idProd = $produkMap[$kodeProduk] ?? null;
                if ($idProd) {
                    $totalBobotPenjualanBatch += $totalPenjualanProduk[$idProd] ?? 1;
                }
            }

            $batchId = DB::table('batch')->insertGetId([
                'nomor_batch'        => $j['nomor'],
                'tanggal_produksi'   => $j['tanggal'],
                'tanggal_kadaluarsa' => Carbon::parse($j['tanggal'])->addMonths(6)->format('Y-m-d'),
                'status'             => 'selesai',
                'checklist_sop'      => 1,
                'sop_details'        => 'SOP Manufaktur Terpenuhi dengan Penyesuaian Aktual',
                'biaya_bahan'        => 0,
                'biaya_tenagakerja'  => $j['tk'],
                'biaya_overhead'     => $overhead,
                'total_biaya'        => 0,
                'user_id'            => $userId,
                'created_at'         => Carbon::parse($j['tanggal']),
                'updated_at'         => Carbon::parse($j['tanggal']),
            ]);

            $totalBiayaBahanBatch = 0;
            $kebutuhanBahanBatch = [];

            foreach ($j['varian'] as $kodeProduk) {
                $idProd = $produkMap[$kodeProduk] ?? null;
                if (!$idProd) continue;

                // 2. Hitung target per varian secara proporsional sesuai tingkat kelarisan produk
                $bobotProdukTerjual = $totalPenjualanProduk[$idProd] ?? 1;
                $proporsiPorsi = $totalBobotPenjualanBatch > 0 ? ($bobotProdukTerjual / $totalBobotPenjualanBatch) : (1 / $jumlahVarianInBatch);

                $qtyPerVarianTarget = round($j['qty'] * $proporsiPorsi);
                if ($qtyPerVarianTarget < 1) $qtyPerVarianTarget = 1;

                $persentaseHasilAktual = rand(96, 102) / 100;
                $qtyPerVarianAktual = round($qtyPerVarianTarget * $persentaseHasilAktual);
                if ($qtyPerVarianAktual < 1) $qtyPerVarianAktual = 1;

                $bomItems = DB::table('bom')->where('produk_id', $idProd)->get();
                $totalBiayaBahanVarian = 0;

                foreach ($bomItems as $item) {
                    $qtyBahanTarget = $item->jumlah_kebutuhan * $qtyPerVarianTarget;
                    $persentaseBahanAktual = rand(97, 104) / 100;
                    $qtyBahanAktual = round($qtyBahanTarget * $persentaseBahanAktual);

                    $masterBahan = $bahanBakuMaster[$item->bahan_baku_id] ?? null;
                    $hargaBahanSatuan = $masterBahan ? $masterBahan->harga_satuan : 0;
                    $satuanLower = $masterBahan ? strtolower($masterBahan->satuan) : 'gram';

                    if (in_array($satuanLower, ['kg', 'liter', 'l'])) {
                        $qtyBahanTargetKonversi = $qtyBahanTarget / 1000;
                        $qtyBahanAktualKonversi = $qtyBahanAktual / 1000;
                    } else {
                        $qtyBahanTargetKonversi = $qtyBahanTarget;
                        $qtyBahanAktualKonversi = $qtyBahanAktual;
                    }

                    $totalBiayaBahanVarian += ($qtyBahanAktualKonversi * $hargaBahanSatuan);

                    if (!isset($kebutuhanBahanBatch[$item->bahan_baku_id])) {
                        $kebutuhanBahanBatch[$item->bahan_baku_id] = [
                            'target' => 0,
                            'aktual' => 0
                        ];
                    }
                    $kebutuhanBahanBatch[$item->bahan_baku_id]['target'] += $qtyBahanTargetKonversi;
                    $kebutuhanBahanBatch[$item->bahan_baku_id]['aktual'] += $qtyBahanAktualKonversi;
                }

                $totalBiayaBahanBatch += $totalBiayaBahanVarian;

                $porsiTK = $j['tk'] / $jumlahVarianInBatch;
                $porsiOH = $overhead / $jumlahVarianInBatch;

                $hppAktual = $qtyPerVarianAktual > 0
                    ? (($totalBiayaBahanVarian + $porsiTK + $porsiOH) / $qtyPerVarianAktual)
                    : 0;

                DB::table('batch_hasil')->insert([
                    'batch_id'                 => $batchId,
                    'produk_id'                => $idProd,
                    'hasil_target'             => $qtyPerVarianTarget,
                    'hasil_aktual'             => $qtyPerVarianAktual,
                    'detail_biaya_bahan'       => round($totalBiayaBahanVarian, 2),
                    'detail_biaya_tenagakerja' => round($porsiTK, 2),
                    'detail_biaya_overhead'    => round($porsiOH, 2),
                    'hpp_aktual'               => round($hppAktual, 2),
                    'created_at'               => Carbon::parse($j['tanggal']),
                    'updated_at'               => Carbon::parse($j['tanggal']),
                ]);

                // Update Stok Master: Menambahkan hasil produksi bulan berjalan ke stok siap jual
                $bulanProduksi = (int) Carbon::parse($j['tanggal'])->format('n');
                if ($bulanProduksi === $bulanBerjalan) {
                    DB::table('produk')->where('id', $idProd)->increment('stok', $qtyPerVarianAktual);
                }
            }

            foreach ($kebutuhanBahanBatch as $bahanBakuId => $dataBahan) {
                $targetFix = number_format($dataBahan['target'], 3, '.', '');
                $aktualFix = number_format($dataBahan['aktual'], 3, '.', '');

                DB::table('batch_bahan')->insert([
                    'batch_id'      => $batchId,
                    'bahan_baku_id' => $bahanBakuId,
                    'bahan_target'  => $targetFix,
                    'bahan_aktual'  => $aktualFix,
                    'created_at'    => $j['tanggal'],
                    'updated_at'    => $j['tanggal'],
                ]);
            }

            $totalBiayaSemua = $totalBiayaBahanBatch + $j['tk'] + $overhead;
            DB::table('batch')->where('id', $batchId)->update([
                'biaya_bahan' => round($totalBiayaBahanBatch, 2),
                'total_biaya' => round($totalBiayaSemua, 2)
            ]);
        }
    }
}
