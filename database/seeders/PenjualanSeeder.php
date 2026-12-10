<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PenjualanSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('penjualan')->truncate();
        DB::table('detail_penjualan')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $now = Carbon::now();
        $bulanBerjalan = (int) $now->format('n');

        $produkMap = DB::table('produk')->pluck('id', 'kode_produk')->toArray();
        $pelangganIds = DB::table('pelanggan')->pluck('id')->toArray();
        $metodePembayaran = ['cash', 'qris', 'transfer'];

        // Helper function untuk generate kode
        $generateKode = function ($tanggal) {
            $formattedDate = Carbon::parse($tanggal)->format('Ymd');
            $lastPenjualan = DB::table('penjualan')
                ->whereDate('tanggal_penj', Carbon::parse($tanggal)->format('Y-m-d'))
                ->latest('id')
                ->first();

            $nextNumber = $lastPenjualan && preg_match('/-(\d{3})$/', $lastPenjualan->kode_penjualan, $matches)
                ? (intval($matches[1]) + 1)
                : 1;

            return 'INV-' . $formattedDate . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        };

        $distribusiStandar = [
            'PCR-OR' => 0.15,
            'PCR-CK' => 0.18,
            'PCR-MB' => 0.15,
            'PCR-GR' => 0.09,
            'PCR-TL' => 0.05,
            'PCM-CK' => 0.05,
            'PCM-MB' => 0.05,
            'CBF-TPL' => 0.04,
            'CBF-BIG' => 0.02,
            'BP-OR500' => 0.02,
            'BP-CK500' => 0.02,
            'BP-MB500' => 0.02,
            'BP-GR500' => 0.02,
            'BP-TL500' => 0.02,
            'BP-OR250' => 0.03,
            'BP-CK250' => 0.03,
            'BP-MB250' => 0.03,
            'BP-GR250' => 0.02,
            'BP-TL250' => 0.02,
            'BCJ-CK' => 0.03,
            'BCJ-TR' => 0.02,
        ];

        $profilBulananPelanggan = [
            -3 => [
                'total_target' => 700,
                'hari_pilihan' => [5, 12, 19, 26],
                'produk_distribusi' => $distribusiStandar,
            ],
            -2 => [
                'total_target' => 980,
                'hari_pilihan' => [4, 11, 18, 25],
                'produk_distribusi' => $distribusiStandar,
            ],
            -1 => [
                'total_target' => 950,
                'hari_pilihan' => [4, 11, 18, 25],
                'produk_distribusi' => $distribusiStandar,
            ],
            0 => [
                'total_target' => 770,
                'hari_pilihan' => [3, 10, 17, 20],
                'produk_distribusi' => $distribusiStandar,
            ],
        ];

        foreach ($profilBulananPelanggan as $offsetBulan => $config) {
            $basisBulan = (clone $now)->startOfMonth()->addMonths($offsetBulan);
            $maxHariBulanIni = $basisBulan->daysInMonth;
            $bulanItem = (int) $basisBulan->format('n');

            $tanggalPilihan = array_map(
                fn($hari) => $basisBulan->copy()->day(min($hari, $maxHariBulanIni))->format('Y-m-d'),
                $config['hari_pilihan']
            );

            $jumlahTanggal = count($tanggalPilihan);
            $targetPerTransaksi = floor($config['total_target'] / $jumlahTanggal);
            $sisaBungkus = $config['total_target'] % $jumlahTanggal;

            foreach ($tanggalPilihan as $index => $tanggal) {
                $qtyTransaksiIni = $targetPerTransaksi + ($index === 0 ? $sisaBungkus : 0);

                $penjualanId = DB::table('penjualan')->insertGetId([
                    'kode_penjualan'    => $generateKode($tanggal),
                    'tanggal_penj'      => $tanggal,
                    'total_prod'        => 0,
                    'subtotal_harga'    => 0,
                    'status_customer'   => 'pelanggan',
                    'pelanggan_id'      => !empty($pelangganIds) ? $pelangganIds[array_rand($pelangganIds)] : null,
                    'metode_pembayaran' => $metodePembayaran[array_rand($metodePembayaran)],
                    'created_at'        => Carbon::parse($tanggal),
                    'updated_at'        => Carbon::parse($tanggal),
                ]);

                $totalProdTransaksi = 0;
                $subtotalHargaTransaksi = 0;

                foreach ($config['produk_distribusi'] as $kodeProduk => $persentase) {
                    $faktorAcak = rand(65, 135) / 100;
                    $qtyProduk = round(($qtyTransaksiIni * $persentase) * $faktorAcak);

                    if ($qtyProduk > 0) {
                        $idProduk = $produkMap[$kodeProduk] ?? null;
                        if ($idProduk) {
                            $produk = DB::table('produk')->where('id', $idProduk)->first();
                            $totalHargaDetail = $qtyProduk * $produk->harga_jual;

                            DB::table('detail_penjualan')->insert([
                                'penjualan_id'  => $penjualanId,
                                'produk_id'     => $idProduk,
                                'jumlah_produk' => $qtyProduk,
                                'total_harga'   => $totalHargaDetail,
                                'created_at'    => Carbon::parse($tanggal),
                                'updated_at'    => Carbon::parse($tanggal),
                            ]);

                            if ($bulanItem === $bulanBerjalan) {
                                DB::table('produk')->where('id', $idProduk)->decrement('stok', $qtyProduk);
                            }

                            $totalProdTransaksi += $qtyProduk;
                            $subtotalHargaTransaksi += $totalHargaDetail;
                        }
                    }
                }

                DB::table('penjualan')->where('id', $penjualanId)->update([
                    'total_prod'     => $totalProdTransaksi,
                    'subtotal_harga' => $subtotalHargaTransaksi
                ]);
            }
        }

        $produkKodes = array_keys($produkMap);

        for ($i = 1; $i <= 100; $i++) {
            $offsetAcak = rand(-3, 0);
            $basisBulanAcak = (clone $now)->startOfMonth()->addMonths($offsetAcak);
            $hariAcak = rand(1, $basisBulanAcak->daysInMonth);
            $tanggalAcak = $basisBulanAcak->copy()->day($hariAcak)->format('Y-m-d');

            $penjualanId = DB::table('penjualan')->insertGetId([
                'kode_penjualan'    => $generateKode($tanggalAcak),
                'tanggal_penj'      => $tanggalAcak,
                'total_prod'        => 0,
                'subtotal_harga'    => 0,
                'status_customer'   => 'pelanggan',
                'pelanggan_id'      => !empty($pelangganIds) ? $pelangganIds[array_rand($pelangganIds)] : null,
                'metode_pembayaran' => $metodePembayaran[array_rand($metodePembayaran)],
                'created_at'        => Carbon::parse($tanggalAcak),
                'updated_at'        => Carbon::parse($tanggalAcak),
            ]);

            $qtyBeliEceran = rand(1, 5);
            $kodeTerpilih = $produkKodes[array_rand($produkKodes)];
            $idProduk = $produkMap[$kodeTerpilih];

            $produk = DB::table('produk')->where('id', $idProduk)->first();
            $totalHargaDetail = $qtyBeliEceran * $produk->harga_jual;

            DB::table('detail_penjualan')->insert([
                'penjualan_id'  => $penjualanId,
                'produk_id'     => $idProduk,
                'jumlah_produk' => $qtyBeliEceran,
                'total_harga'   => $totalHargaDetail,
                'created_at'    => Carbon::parse($tanggalAcak),
                'updated_at'    => Carbon::parse($tanggalAcak),
            ]);

            DB::table('penjualan')->where('id', $penjualanId)->update([
                'total_prod'     => $qtyBeliEceran,
                'subtotal_harga' => $totalHargaDetail
            ]);
        }
    }
}
