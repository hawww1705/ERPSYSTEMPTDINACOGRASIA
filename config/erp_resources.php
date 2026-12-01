<?php

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;

/*
|--------------------------------------------------------------------------
| Konfigurasi Resource CRUD Generik — PT Dinaco Grasia ERP
|--------------------------------------------------------------------------
| Menambah modul master/CRUD baru cukup menambahkan 1 entri array di sini.
| CrudController & view crud/index.blade.php + crud/form.blade.php otomatis
| merender tabel, pencarian, filter, sorting, paginasi, form, dan validasi.
*/

return [
    'products' => [
        'title' => 'Master Produk',
        'singular' => 'Produk',
        'description' => 'Kelola katalog produk sendiri (Paquito, Azano, Shunton, Home Care) serta produk OEM / toll manufacturing.',
        'icon' => 'sparkles',
        'group' => 'Master Data',
        'model' => Product::class,
        'with' => ['unit', 'oemCustomer'],
        'searchable' => ['sku', 'name', 'brand', 'category', 'aroma_variant'],
        'default_sort' => ['field' => 'id', 'direction' => 'desc'],
        'filters' => [
            'brand' => [
                'label' => 'Merek',
                'options' => ['Paquito', 'Azano', 'Shunton', 'Home Care', 'OEM'],
            ],
            'category' => [
                'label' => 'Kategori',
                'options' => ['Sabun Batang', 'Body Care', 'Perfume', 'Baby Care', 'Air Freshener', 'Toilet Ball'],
            ],
        ],
        'columns' => [
            ['key' => 'sku', 'label' => 'SKU', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Produk', 'type' => 'text', 'sortable' => true, 'subkey' => 'aroma_variant'],
            ['key' => 'brand', 'label' => 'Merek', 'type' => 'badge', 'sortable' => true],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'text', 'sortable' => true],
            ['key' => 'size_spec', 'label' => 'Ukuran', 'type' => 'text'],
            ['key' => 'selling_price', 'label' => 'Harga Jual', 'type' => 'currency', 'sortable' => true],
            ['key' => 'hpp_cost', 'label' => 'HPP/Unit', 'type' => 'currency', 'sortable' => true],
            ['key' => 'is_oem', 'label' => 'Tipe', 'type' => 'oem_flag'],
        ],
        'fields' => [
            ['name' => 'sku', 'label' => 'Kode SKU', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: PAQ-BS-WV120', 'rules' => 'required|string|max:40|unique:products,sku,{id}'],
            ['name' => 'name', 'label' => 'Nama Produk', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: Paquito Bar Soap Wild Violet 120gr', 'rules' => 'required|string|max:160'],
            ['name' => 'brand', 'label' => 'Merek', 'type' => 'select', 'required' => true, 'options' => ['Paquito' => 'Paquito', 'Azano' => 'Azano', 'Shunton' => 'Shunton', 'Home Care' => 'Home Care', 'OEM' => 'OEM / Private Label'], 'rules' => 'required|string'],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'required' => true, 'options' => ['Sabun Batang' => 'Sabun Batang', 'Body Care' => 'Body Care', 'Perfume' => 'Perfume', 'Baby Care' => 'Baby Care', 'Air Freshener' => 'Air Freshener', 'Toilet Ball' => 'Toilet Ball'], 'rules' => 'required|string'],
            ['name' => 'aroma_variant', 'label' => 'Varian Aroma', 'type' => 'text', 'placeholder' => 'cth: Wild Violet / Spring Blossom', 'rules' => 'nullable|string|max:100'],
            ['name' => 'size_spec', 'label' => 'Ukuran / Netto', 'type' => 'text', 'placeholder' => 'cth: 120 gr / 250 ml', 'rules' => 'nullable|string|max:60'],
            ['name' => 'unit_id', 'label' => 'Satuan', 'type' => 'relation', 'required' => true, 'relation_model' => Unit::class, 'option_label' => 'name', 'rules' => 'required|exists:units,id'],
            ['name' => 'selling_price', 'label' => 'Harga Jual (Rp)', 'type' => 'number', 'step' => '100', 'required' => true, 'rules' => 'required|numeric|min:0'],
            ['name' => 'hpp_cost', 'label' => 'HPP per Unit (Rp)', 'type' => 'number', 'step' => '100', 'help' => 'Diperbarui otomatis saat Formula/BOM aktif disimpan.', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'min_stock', 'label' => 'Batas Stok Minimum', 'type' => 'number', 'required' => true, 'default' => 200, 'rules' => 'required|numeric|min:0'],
            ['name' => 'shelf_life_months', 'label' => 'Masa Simpan (Bulan)', 'type' => 'number', 'default' => 24, 'rules' => 'required|integer|min:1|max:120'],
            ['name' => 'is_oem', 'label' => 'Produk OEM / Toll Manufacturing', 'type' => 'checkbox', 'rules' => 'boolean'],
            ['name' => 'oem_customer_id', 'label' => 'Mitra OEM (Opsional)', 'type' => 'relation', 'relation_model' => Customer::class, 'option_label' => 'name', 'rules' => 'nullable|exists:customers,id'],
            ['name' => 'is_active', 'label' => 'Status Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
            ['name' => 'description', 'label' => 'Deskripsi Produk', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
        ],
    ],

    'materials' => [
        'title' => 'Bahan Baku & Kemasan',
        'singular' => 'Bahan / Kemasan',
        'description' => 'Data soap noodle, fragrance oil, surfaktan, ekstrak botani, botol, dus, dan label kemasan.',
        'icon' => 'flask-round',
        'group' => 'Master Data',
        'model' => Material::class,
        'with' => ['unit', 'defaultSupplier'],
        'searchable' => ['code', 'name', 'type', 'category'],
        'default_sort' => ['field' => 'code', 'direction' => 'asc'],
        'filters' => [
            'type' => [
                'label' => 'Tipe',
                'options' => ['Bahan Baku', 'Kemasan'],
            ],
        ],
        'columns' => [
            ['key' => 'code', 'label' => 'Kode', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Bahan / Kemasan', 'type' => 'text', 'sortable' => true, 'subkey' => 'category'],
            ['key' => 'type', 'label' => 'Tipe', 'type' => 'badge', 'sortable' => true],
            ['key' => 'unit.code', 'label' => 'Satuan', 'type' => 'text'],
            ['key' => 'unit_cost', 'label' => 'Harga Satuan', 'type' => 'currency', 'sortable' => true],
            ['key' => 'min_stock', 'label' => 'Stok Min', 'type' => 'number', 'sortable' => true],
            ['key' => 'defaultSupplier.name', 'label' => 'Supplier Utama', 'type' => 'text'],
        ],
        'fields' => [
            ['name' => 'code', 'label' => 'Kode Material', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: RM-SOAP-01', 'rules' => 'required|string|max:40|unique:materials,code,{id}'],
            ['name' => 'name', 'label' => 'Nama Bahan / Kemasan', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:160'],
            ['name' => 'type', 'label' => 'Tipe Material', 'type' => 'select', 'required' => true, 'options' => ['Bahan Baku' => 'Bahan Baku', 'Kemasan' => 'Kemasan'], 'rules' => 'required|in:Bahan Baku,Kemasan'],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => ['Soap Base' => 'Soap Base', 'Fragrance' => 'Fragrance & Essential Oil', 'Active/Extract' => 'Active / Botanical Extract', 'Surfactant' => 'Surfactant & Emollient', 'Packaging Primer' => 'Kemasan Primer (Botol/Wrapper)', 'Packaging Sekunder' => 'Kemasan Sekunder (Dus/Label)'], 'rules' => 'nullable|string'],
            ['name' => 'unit_id', 'label' => 'Satuan', 'type' => 'relation', 'required' => true, 'relation_model' => Unit::class, 'option_label' => 'name', 'rules' => 'required|exists:units,id'],
            ['name' => 'default_supplier_id', 'label' => 'Supplier Utama', 'type' => 'relation', 'relation_model' => Supplier::class, 'option_label' => 'name', 'rules' => 'nullable|exists:suppliers,id'],
            ['name' => 'unit_cost', 'label' => 'Harga per Satuan (Rp)', 'type' => 'number', 'step' => '100', 'required' => true, 'rules' => 'required|numeric|min:0'],
            ['name' => 'min_stock', 'label' => 'Stok Minimum', 'type' => 'number', 'required' => true, 'default' => 100, 'rules' => 'required|numeric|min:0'],
            ['name' => 'shelf_life_months', 'label' => 'Masa Simpan (Bulan)', 'type' => 'number', 'default' => 18, 'rules' => 'required|integer|min:1|max:120'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
            ['name' => 'description', 'label' => 'Spesifikasi / Catatan', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
        ],
    ],

    'suppliers' => [
        'title' => 'Master Supplier',
        'singular' => 'Supplier',
        'description' => 'Pemasok bahan baku kimia kosmetik, parfum impor, botol, karton, dan kemasan PT Dinaco Grasia.',
        'icon' => 'truck',
        'group' => 'Master Data',
        'model' => Supplier::class,
        'with' => [],
        'searchable' => ['code', 'name', 'category', 'contact_person', 'city'],
        'default_sort' => ['field' => 'name', 'direction' => 'asc'],
        'filters' => [
            'category' => [
                'label' => 'Kategori',
                'options' => ['Bahan Kimia & Base', 'Fragrance & Essential Oil', 'Kemasan & Botol', 'Karton & Label'],
            ],
        ],
        'columns' => [
            ['key' => 'code', 'label' => 'Kode', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Supplier', 'type' => 'text', 'sortable' => true, 'subkey' => 'city'],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'badge'],
            ['key' => 'contact_person', 'label' => 'Kontak PIC', 'type' => 'text', 'subkey' => 'phone'],
            ['key' => 'payment_terms', 'label' => 'Termin', 'type' => 'days'],
            ['key' => 'is_active', 'label' => 'Status', 'type' => 'boolean'],
        ],
        'fields' => [
            ['name' => 'code', 'label' => 'Kode Supplier', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: SUP-006', 'rules' => 'required|string|max:30|unique:suppliers,code,{id}'],
            ['name' => 'name', 'label' => 'Nama Perusahaan Supplier', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:160'],
            ['name' => 'category', 'label' => 'Kategori Pemasok', 'type' => 'select', 'required' => true, 'options' => ['Bahan Kimia & Base' => 'Bahan Kimia & Base', 'Fragrance & Essential Oil' => 'Fragrance & Essential Oil', 'Kemasan & Botol' => 'Kemasan & Botol', 'Karton & Label' => 'Karton & Label', 'Umum' => 'Umum'], 'rules' => 'required|string'],
            ['name' => 'contact_person', 'label' => 'Nama PIC', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            ['name' => 'phone', 'label' => 'No. Telepon / WA', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
            ['name' => 'city', 'label' => 'Kota', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
            ['name' => 'payment_terms', 'label' => 'Termin Pembayaran (Hari)', 'type' => 'number', 'default' => 30, 'rules' => 'required|integer|min:0|max:180'],
            ['name' => 'npwp', 'label' => 'NPWP', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
            ['name' => 'address', 'label' => 'Alamat Lengkap', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
        ],
    ],

    'customers' => [
        'title' => 'Pelanggan, Retailer & Mitra OEM',
        'singular' => 'Pelanggan',
        'description' => 'Kelola jaringan modern trade (Indomaret, Super Indo), distributor regional, toko online, dan klien OEM.',
        'icon' => 'building-2',
        'group' => 'Master Data',
        'model' => Customer::class,
        'with' => [],
        'searchable' => ['code', 'name', 'channel', 'sub_channel', 'city', 'contact_person'],
        'default_sort' => ['field' => 'name', 'direction' => 'asc'],
        'filters' => [
            'channel' => [
                'label' => 'Channel',
                'options' => ['Modern Trade', 'Distributor', 'Online', 'OEM'],
            ],
        ],
        'columns' => [
            ['key' => 'code', 'label' => 'Kode', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Pelanggan / Mitra', 'type' => 'text', 'sortable' => true, 'subkey' => 'city'],
            ['key' => 'channel', 'label' => 'Channel', 'type' => 'badge', 'sortable' => true],
            ['key' => 'contact_person', 'label' => 'PIC', 'type' => 'text', 'subkey' => 'phone'],
            ['key' => 'payment_terms', 'label' => 'Termin', 'type' => 'days'],
            ['key' => 'credit_limit', 'label' => 'Limit Kredit', 'type' => 'currency'],
            ['key' => 'is_oem_partner', 'label' => 'OEM', 'type' => 'oem_flag'],
        ],
        'fields' => [
            ['name' => 'code', 'label' => 'Kode Pelanggan', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: CUST-012', 'rules' => 'required|string|max:30|unique:customers,code,{id}'],
            ['name' => 'name', 'label' => 'Nama Pelanggan / Retailer', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:160'],
            ['name' => 'channel', 'label' => 'Channel Penjualan', 'type' => 'select', 'required' => true, 'options' => ['Modern Trade' => 'Modern Trade', 'Distributor' => 'Distributor', 'Online' => 'Online (Marketplace)', 'OEM' => 'OEM / Toll Manufacturing'], 'rules' => 'required|in:Modern Trade,Distributor,Online,OEM'],
            ['name' => 'sub_channel', 'label' => 'Sub-Channel / Platform', 'type' => 'text', 'placeholder' => 'cth: Minimarket / Tokopedia / Shopee / Private Label', 'rules' => 'nullable|string|max:80'],
            ['name' => 'contact_person', 'label' => 'Nama PIC / Buyer', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            ['name' => 'phone', 'label' => 'No. Telepon', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
            ['name' => 'city', 'label' => 'Kota', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
            ['name' => 'payment_terms', 'label' => 'Termin Pembayaran (Hari)', 'type' => 'number', 'default' => 30, 'rules' => 'required|integer|min:0|max:180'],
            ['name' => 'credit_limit', 'label' => 'Limit Kredit (Rp)', 'type' => 'number', 'step' => '1000000', 'default' => 150000000, 'rules' => 'required|numeric|min:0'],
            ['name' => 'is_oem_partner', 'label' => 'Mitra OEM / Maklon', 'type' => 'checkbox', 'rules' => 'boolean'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
            ['name' => 'address', 'label' => 'Alamat Pengiriman', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
            ['name' => 'oem_notes', 'label' => 'Catatan Spesifikasi OEM (Opsional)', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
        ],
    ],

    'warehouses' => [
        'title' => 'Master Gudang',
        'singular' => 'Gudang',
        'description' => 'Lokasi penyimpanan bahan baku, kemasan, dan barang jadi di pabrik Semarang.',
        'icon' => 'warehouse',
        'group' => 'Master Data',
        'model' => Warehouse::class,
        'with' => [],
        'searchable' => ['code', 'name', 'type', 'pic_name'],
        'default_sort' => ['field' => 'code', 'direction' => 'asc'],
        'filters' => [
            'type' => [
                'label' => 'Tipe Gudang',
                'options' => ['Bahan Baku', 'Kemasan', 'Barang Jadi', 'Karantina/QC'],
            ],
        ],
        'columns' => [
            ['key' => 'code', 'label' => 'Kode', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Gudang', 'type' => 'text', 'sortable' => true],
            ['key' => 'type', 'label' => 'Tipe', 'type' => 'badge'],
            ['key' => 'pic_name', 'label' => 'Penanggung Jawab', 'type' => 'text'],
            ['key' => 'capacity_note', 'label' => 'Kapasitas', 'type' => 'text'],
            ['key' => 'is_active', 'label' => 'Status', 'type' => 'boolean'],
        ],
        'fields' => [
            ['name' => 'code', 'label' => 'Kode Gudang', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:30|unique:warehouses,code,{id}'],
            ['name' => 'name', 'label' => 'Nama Gudang', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:120'],
            ['name' => 'type', 'label' => 'Tipe Gudang', 'type' => 'select', 'required' => true, 'options' => ['Bahan Baku' => 'Bahan Baku', 'Kemasan' => 'Kemasan', 'Barang Jadi' => 'Barang Jadi', 'Karantina/QC' => 'Karantina/QC'], 'rules' => 'required|string'],
            ['name' => 'pic_name', 'label' => 'Kepala Gudang / PIC', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            ['name' => 'capacity_note', 'label' => 'Catatan Kapasitas', 'type' => 'text', 'placeholder' => 'cth: 450 Pallet / Suhu Terkontrol 24°C', 'rules' => 'nullable|string|max:120'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
            ['name' => 'address', 'label' => 'Lokasi / Area Pabrik', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
        ],
    ],

    'units' => [
        'title' => 'Master Satuan (UoM)',
        'singular' => 'Satuan',
        'description' => 'Standar satuan ukur untuk formula produksi, bahan baku, dan kemasan penjualan.',
        'icon' => 'scale',
        'group' => 'Master Data',
        'model' => Unit::class,
        'with' => [],
        'searchable' => ['code', 'name', 'category'],
        'default_sort' => ['field' => 'code', 'direction' => 'asc'],
        'filters' => [
            'category' => [
                'label' => 'Kategori',
                'options' => ['Berat', 'Volume', 'Unit', 'Kemasan'],
            ],
        ],
        'columns' => [
            ['key' => 'code', 'label' => 'Kode', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Satuan', 'type' => 'text', 'sortable' => true],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'badge'],
            ['key' => 'description', 'label' => 'Keterangan', 'type' => 'text'],
            ['key' => 'is_active', 'label' => 'Status', 'type' => 'boolean'],
        ],
        'fields' => [
            ['name' => 'code', 'label' => 'Simbol / Kode', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: kg / pcs / btl / ktn', 'rules' => 'required|string|max:20|unique:units,code,{id}'],
            ['name' => 'name', 'label' => 'Nama Satuan', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: Kilogram', 'rules' => 'required|string|max:80'],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'required' => true, 'options' => ['Berat' => 'Berat', 'Volume' => 'Volume', 'Unit' => 'Unit', 'Kemasan' => 'Kemasan'], 'rules' => 'required|string'],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'text', 'rules' => 'nullable|string|max:160'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
        ],
    ],

    'purchase-requests' => [
        'title' => 'Permintaan Pembelian (PR)',
        'singular' => 'Permintaan Pembelian',
        'description' => 'Pengajuan kebutuhan bahan baku dan kemasan dari tim Produksi & Gudang sebelum penerbitan PO.',
        'icon' => 'clipboard-list',
        'group' => 'Pembelian',
        'model' => PurchaseRequest::class,
        'with' => ['material.unit', 'requester'],
        'searchable' => ['pr_number', 'department', 'status', 'notes'],
        'default_sort' => ['field' => 'request_date', 'direction' => 'desc'],
        'auto_number' => ['field' => 'pr_number', 'code' => 'PR'],
        'filters' => [
            'status' => [
                'label' => 'Status',
                'options' => ['Menunggu', 'Disetujui', 'Dipesan', 'Ditolak'],
            ],
        ],
        'columns' => [
            ['key' => 'pr_number', 'label' => 'No. PR', 'type' => 'code', 'sortable' => true],
            ['key' => 'request_date', 'label' => 'Tgl Ajuan', 'type' => 'date', 'sortable' => true],
            ['key' => 'department', 'label' => 'Departemen', 'type' => 'text'],
            ['key' => 'material.name', 'label' => 'Bahan / Kemasan', 'type' => 'text'],
            ['key' => 'quantity', 'label' => 'Jumlah', 'type' => 'number', 'sortable' => true],
            ['key' => 'estimated_cost', 'label' => 'Estimasi Biaya', 'type' => 'currency'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'sortable' => true],
        ],
        'fields' => [
            ['name' => 'request_date', 'label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => true, 'default' => 'today', 'rules' => 'required|date'],
            ['name' => 'needed_date', 'label' => 'Tanggal Dibutuhkan', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'department', 'label' => 'Departemen Pemohon', 'type' => 'select', 'required' => true, 'options' => ['Produksi' => 'Produksi', 'Gudang & Logistik' => 'Gudang & Logistik', 'QC & R&D' => 'QC & R&D', 'Umum' => 'Umum'], 'rules' => 'required|string'],
            ['name' => 'material_id', 'label' => 'Bahan / Kemasan', 'type' => 'relation', 'required' => true, 'relation_model' => Material::class, 'option_label' => 'name', 'rules' => 'required|exists:materials,id'],
            ['name' => 'quantity', 'label' => 'Jumlah Diminta', 'type' => 'number', 'step' => '0.01', 'required' => true, 'rules' => 'required|numeric|min:0.01'],
            ['name' => 'estimated_cost', 'label' => 'Estimasi Total (Rp)', 'type' => 'number', 'step' => '1000', 'required' => true, 'rules' => 'required|numeric|min:0'],
            ['name' => 'status', 'label' => 'Status Persetujuan', 'type' => 'select', 'required' => true, 'options' => ['Menunggu' => 'Menunggu', 'Disetujui' => 'Disetujui', 'Dipesan' => 'Dipesan', 'Ditolak' => 'Ditolak'], 'default' => 'Menunggu', 'rules' => 'required|string'],
            ['name' => 'notes', 'label' => 'Alasan / Kebutuhan', 'type' => 'textarea', 'col_span' => 2, 'rules' => 'nullable|string'],
        ],
    ],

    'employees' => [
        'title' => 'Data Karyawan',
        'singular' => 'Karyawan',
        'description' => 'Direktori tim operasional pabrik Semarang: Produksi, QC & R&D, Gudang, Sales, dan Finance.',
        'icon' => 'users',
        'group' => 'HR Ringan',
        'model' => Employee::class,
        'with' => [],
        'searchable' => ['employee_code', 'name', 'position', 'department', 'email'],
        'default_sort' => ['field' => 'employee_code', 'direction' => 'asc'],
        'filters' => [
            'department' => [
                'label' => 'Departemen',
                'options' => ['Produksi', 'Gudang & Logistik', 'QC & R&D', 'Sales & Marketing', 'Keuangan & Admin', 'Manajemen'],
            ],
            'employment_status' => [
                'label' => 'Status Kerja',
                'options' => ['Tetap', 'Kontrak', 'Magang'],
            ],
        ],
        'columns' => [
            ['key' => 'employee_code', 'label' => 'NIP', 'type' => 'code', 'sortable' => true],
            ['key' => 'name', 'label' => 'Nama Karyawan', 'type' => 'text', 'sortable' => true, 'subkey' => 'position'],
            ['key' => 'department', 'label' => 'Departemen', 'type' => 'badge', 'sortable' => true],
            ['key' => 'employment_status', 'label' => 'Status', 'type' => 'badge'],
            ['key' => 'join_date', 'label' => 'Tgl Masuk', 'type' => 'date', 'sortable' => true],
            ['key' => 'base_salary', 'label' => 'Gaji Pokok', 'type' => 'currency'],
            ['key' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
        ],
        'fields' => [
            ['name' => 'employee_code', 'label' => 'NIP Karyawan', 'type' => 'text', 'required' => true, 'placeholder' => 'cth: DG-016', 'rules' => 'required|string|max:30|unique:employees,employee_code,{id}'],
            ['name' => 'name', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:120'],
            ['name' => 'position', 'label' => 'Jabatan', 'type' => 'text', 'required' => true, 'rules' => 'required|string|max:100'],
            ['name' => 'department', 'label' => 'Departemen', 'type' => 'select', 'required' => true, 'options' => ['Produksi' => 'Produksi', 'Gudang & Logistik' => 'Gudang & Logistik', 'QC & R&D' => 'QC & R&D', 'Sales & Marketing' => 'Sales & Marketing', 'Keuangan & Admin' => 'Keuangan & Admin', 'Manajemen' => 'Manajemen'], 'rules' => 'required|string'],
            ['name' => 'employment_status', 'label' => 'Status Kepegawaian', 'type' => 'select', 'required' => true, 'options' => ['Tetap' => 'Tetap', 'Kontrak' => 'Kontrak', 'Magang' => 'Magang'], 'rules' => 'required|string'],
            ['name' => 'join_date', 'label' => 'Tanggal Bergabung', 'type' => 'date', 'required' => true, 'default' => 'today', 'rules' => 'required|date'],
            ['name' => 'phone', 'label' => 'No. Handphone', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
            ['name' => 'email', 'label' => 'Email Perusahaan', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
            ['name' => 'base_salary', 'label' => 'Gaji Pokok (Rp)', 'type' => 'number', 'step' => '100000', 'required' => true, 'rules' => 'required|numeric|min:0'],
            ['name' => 'is_active', 'label' => 'Karyawan Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
        ],
    ],
];
