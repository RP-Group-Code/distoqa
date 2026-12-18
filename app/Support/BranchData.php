<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class BranchData
{
    public const REQUEST_ATTRIBUTE = 'workspace_branch_id';

    public const MASTERS = [
        'jenis_barang', 'group_barang', 'satuan', 'group_customer', 'supplier', 'customer',
        'salesman', 'jenis_mobil', 'mobil', 'barang', 'harga_beli', 'harga_jual', 'jabatan', 'teams',
    ];

    public const STOCK = ['stok_barang', 'stok_kartu'];

    public const MASTER_UNIQUES = [
        'jenis_barang' => ['kode'], 'group_barang' => ['kode'], 'satuan' => ['kode'], 'group_customer' => ['kode'],
        'supplier' => ['kode'], 'customer' => ['kode'], 'salesman' => ['kode'], 'jenis_mobil' => ['kode'],
        'mobil' => ['plat_nomor'], 'barang' => ['sku', 'barcode'], 'harga_beli' => ['kode_harga'], 'jabatan' => ['kode'],
    ];

    public const DOCUMENTS = [
        'purchase_order_head' => ['Purchase Order', ['finance']],
        'pembelian_invoice_head' => ['Invoice Pembelian', ['finance']],
        'pembelian_head' => ['Pembelian', ['finance']],
        'sales_order_head' => ['Sales Order', ['finance']],
        'delivery_head' => ['Delivery Order', ['operations', 'warehouse']],
        'load_barang_head' => ['Load Gudang', ['operations', 'warehouse']],
        'sales_invoice_head' => ['Sales Invoice', ['finance']],
        'penjualan_head' => ['Penjualan', ['finance']],
        'good_stok' => ['Good Stok', ['operations']],
        'bad_stok' => ['Bad Stok', ['operations']],
        'retur_stok' => ['Retur Stok', ['operations']],
    ];

    public static function id(): ?int
    {
        return request()->attributes->get(self::REQUEST_ATTRIBUTE);
    }

    public static function table(string $table): Builder
    {
        return self::scope(DB::table($table), $table);
    }

    public static function scope($query, string $table)
    {
        $branchId = self::id();
        if ($branchId === null) {
            return $query;
        }

        if ($table === 'gudang') {
            return $query->where(function ($query) use ($branchId) {
                $query->where('gudang.cabang_id', $branchId)
                    ->orWhereExists(fn ($assigned) => $assigned->selectRaw('1')->from('gudang_cabang')
                        ->whereColumn('gudang_cabang.gudang_id', 'gudang.id')->where('gudang_cabang.cabang_id', $branchId));
            });
        }

        if ($table === 'cabang') {
            return $query->where('cabang.id', $branchId);
        }

        if (in_array($table, self::MASTERS, true) || in_array($table, self::STOCK, true)
            || isset(self::DOCUMENTS[$table]) || in_array($table, ['users', 'pegawai', 'transaksi_cabang', 'delivery_receipts'], true)) {
            $query->where($table.'.cabang_id', $branchId);
        }

        if (in_array($table, [...self::STOCK, 'good_stok', 'bad_stok', 'retur_stok'], true)) {
            $query->whereIn($table.'.gudang_id', self::table('gudang')->select('gudang.id'));
        }

        return $query;
    }
}
