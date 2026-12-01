<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\BankAccount;
use App\Models\Bom;
use App\Models\BomItem;
use App\Models\CashTransaction;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Employee;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionPlan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\QcInspection;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesQuotation;
use App\Models\SalesQuotationItem;
use App\Models\SalesReturn;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use App\Services\AutomationService;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $docNum = app(DocumentNumberService::class);
        $docNum->ensureDefaults();

        // 1. Company Profile
        CompanySetting::current();

        // 2. Demo Users (6 Roles)
        $usersData = [
            ['name' => 'Ratna Dewi', 'email' => 'admin@dinacograsia.co.id', 'role' => 'Admin', 'department' => 'IT & Sistem', 'phone' => '0811-2780-1001'],
            ['name' => 'Hendra Wijaya', 'email' => 'manager@dinacograsia.co.id', 'role' => 'Manager', 'department' => 'Manajemen Operasional', 'phone' => '0811-2780-1002'],
            ['name' => 'Siti Nurhaliza', 'email' => 'produksi@dinacograsia.co.id', 'role' => 'Produksi', 'department' => 'Produksi & QC', 'phone' => '0812-2780-1003'],
            ['name' => 'Bagus Pratama', 'email' => 'gudang@dinacograsia.co.id', 'role' => 'Gudang', 'department' => 'Gudang & Logistik', 'phone' => '0812-2780-1004'],
            ['name' => 'Clarissa Putri', 'email' => 'sales@dinacograsia.co.id', 'role' => 'Sales', 'department' => 'Sales & Key Account', 'phone' => '0813-2780-1005'],
            ['name' => 'Nadia Kusuma', 'email' => 'finance@dinacograsia.co.id', 'role' => 'Finance', 'department' => 'Keuangan & Akuntansi', 'phone' => '0813-2780-1006'],
        ];
        $users = [];
        foreach ($usersData as $u) {
            $users[$u['role']] = User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'password' => Hash::make('dinaco123'),
                    'role' => $u['role'],
                    'department' => $u['department'],
                    'phone' => $u['phone'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Units
        $unitsDef = [
            ['code' => 'pcs', 'name' => 'Pieces (Pcs)', 'category' => 'Unit', 'description' => 'Satuan eceran / satuan batang'],
            ['code' => 'btl', 'name' => 'Botol', 'category' => 'Kemasan', 'description' => 'Botol lotion, body wash, parfum'],
            ['code' => 'kg', 'name' => 'Kilogram', 'category' => 'Berat', 'description' => 'Bahan baku curah padat & cair'],
            ['code' => 'ltr', 'name' => 'Liter', 'category' => 'Volume', 'description' => 'Pelarut, fragrance & ekstrak cair'],
            ['code' => 'lbr', 'name' => 'Lembar / Roll', 'category' => 'Kemasan', 'description' => 'Wrapper, stiker label, inner box'],
            ['code' => 'ktn', 'name' => 'Karton', 'category' => 'Kemasan', 'description' => 'Master carton box pengiriman'],
        ];
        $units = [];
        foreach ($unitsDef as $ud) {
            $units[$ud['code']] = Unit::create($ud);
        }

        // 4. Warehouses (3)
        $whRm = Warehouse::create([
            'code' => 'GDG-RM',
            'name' => 'Gudang Bahan Baku & Fragrance',
            'type' => 'Bahan Baku',
            'address' => 'Blok A Kawasan Industri Terboyo, Semarang',
            'pic_name' => 'Bagus Pratama',
            'capacity_note' => 'Suhu terkontrol 22°C • 320 Pallet',
        ]);
        $whPkg = Warehouse::create([
            'code' => 'GDG-PKG',
            'name' => 'Gudang Kemasan & Karton',
            'type' => 'Kemasan',
            'address' => 'Blok B Kawasan Industri Terboyo, Semarang',
            'pic_name' => 'Arif Hidayat',
            'capacity_note' => 'Area Kering • 280 Pallet',
        ]);
        $whFg = Warehouse::create([
            'code' => 'GDG-FG',
            'name' => 'Gudang Barang Jadi Semarang',
            'type' => 'Barang Jadi',
            'address' => 'Blok C Dock Pengiriman Terboyo, Semarang',
            'pic_name' => 'Bagus Pratama',
            'capacity_note' => 'Zona FEFO & OEM Staging • 650 Pallet',
        ]);

        // 5. Suppliers (5)
        $suppliersDef = [
            ['code' => 'SUP-001', 'name' => 'PT Kao Chemicals Indonesia', 'category' => 'Bahan Kimia & Base', 'contact_person' => 'Bambang Suryo', 'phone' => '031-8432100', 'email' => 'sales@kaochem.co.id', 'city' => 'Surabaya', 'payment_terms' => 30, 'npwp' => '01.302.114.2-615.000', 'address' => 'Jl. Rungkut Industri III No. 18, Surabaya'],
            ['code' => 'SUP-002', 'name' => 'PT Givaudan Fragrance Indonesia', 'category' => 'Fragrance & Essential Oil', 'contact_person' => 'Larasati Dewi', 'phone' => '021-5790332', 'email' => 'id.orders@givaudan-demo.co.id', 'city' => 'Jakarta', 'payment_terms' => 45, 'npwp' => '01.551.890.1-056.000', 'address' => 'Kawasan Industri Pulogadung, Jakarta Timur'],
            ['code' => 'SUP-003', 'name' => 'PT Berlina Kemasan Plastik Tbk', 'category' => 'Kemasan & Botol', 'contact_person' => 'Taufik Rahman', 'phone' => '021-5523190', 'email' => 'order@berlina-pack.co.id', 'city' => 'Tangerang', 'payment_terms' => 30, 'npwp' => '01.219.442.8-415.000', 'address' => 'Jl. Raya Mauk KM 5, Tangerang'],
            ['code' => 'SUP-004', 'name' => 'PT Pura Barutama Packaging', 'category' => 'Karton & Label', 'contact_person' => 'Agus Salim', 'phone' => '0291-444361', 'email' => 'packaging@puragroup-demo.co.id', 'city' => 'Kudus', 'payment_terms' => 30, 'npwp' => '01.102.776.4-506.000', 'address' => 'Jl. AKBP Agil Kusumadya KM 4, Kudus'],
            ['code' => 'SUP-005', 'name' => 'PT Brataco Chemika Semarang', 'category' => 'Bahan Kimia & Base', 'contact_person' => 'Dewi Anggraini', 'phone' => '024-3547821', 'email' => 'semarang@brataco-demo.co.id', 'city' => 'Semarang', 'payment_terms' => 14, 'npwp' => '01.409.331.9-504.000', 'address' => 'Jl. Cendrawasih No. 42, Semarang'],
        ];
        $suppliers = [];
        foreach ($suppliersDef as $sd) {
            $suppliers[$sd['code']] = Supplier::create($sd);
        }

        // 6. Customers (12 — Modern Trade, Distributor, Online, OEM)
        $customersDef = [
            ['code' => 'CUST-001', 'name' => 'PT Indomarco Prismatama (Indomaret)', 'channel' => 'Modern Trade', 'sub_channel' => 'Minimarket Nasional', 'contact_person' => 'Rudi Hartono', 'phone' => '021-50897400', 'email' => 'buying.pc@indomaret-demo.co.id', 'city' => 'Jakarta & DC Semarang', 'payment_terms' => 45, 'credit_limit' => 850000000, 'is_oem_partner' => true, 'oem_notes' => 'Standar Private Label Indomaret: emboss logo, berat 100gr ±2gr, expired min 22 bulan saat masuk DC.', 'address' => 'DC Indomaret Kawasan Industri Wijayakusuma, Semarang'],
            ['code' => 'CUST-002', 'name' => 'PT Lion Super Indo (Super Indo)', 'channel' => 'Modern Trade', 'sub_channel' => 'Supermarket', 'contact_person' => 'Maya Kartika', 'phone' => '021-29293300', 'email' => 'merchandise@superindo-demo.co.id', 'city' => 'Jakarta & Semarang', 'payment_terms' => 30, 'credit_limit' => 600000000, 'is_oem_partner' => true, 'oem_notes' => 'Program OEM 365 Super Indo: botol HDPE putih mutiara, bebas paraben, sertifikat Halal & BPOM wajib.', 'address' => 'DC Super Indo Jawa Tengah, Ungaran'],
            ['code' => 'CUST-003', 'name' => 'PT Sumber Alfaria Trijaya (Alfamart)', 'channel' => 'Modern Trade', 'sub_channel' => 'Minimarket Nasional', 'contact_person' => 'Dian Sastro', 'phone' => '021-55755966', 'email' => 'purchasing@alfamart-demo.co.id', 'city' => 'Semarang', 'payment_terms' => 45, 'credit_limit' => 750000000, 'is_oem_partner' => false, 'address' => 'DC Alfamart Tugu, Semarang'],
            ['code' => 'CUST-004', 'name' => 'Ada Swalayan Semarang', 'channel' => 'Modern Trade', 'sub_channel' => 'Local Modern Trade', 'contact_person' => 'Wibowo Santoso', 'phone' => '024-8441500', 'email' => 'buyer@adaswalayan-demo.co.id', 'city' => 'Semarang', 'payment_terms' => 21, 'credit_limit' => 250000000, 'is_oem_partner' => false, 'address' => 'Jl. Majapahit No. 325, Semarang'],
            ['code' => 'CUST-005', 'name' => 'CV Surya Makmur Distribusi', 'channel' => 'Distributor', 'sub_channel' => 'Distributor Jateng & DIY', 'contact_person' => 'Herry Gunawan', 'phone' => '024-7609211', 'email' => 'order@suryamakmur-dist.co.id', 'city' => 'Semarang', 'payment_terms' => 30, 'credit_limit' => 500000000, 'is_oem_partner' => false, 'address' => 'Jl. Kaligawe Raya KM 5, Semarang'],
            ['code' => 'CUST-006', 'name' => 'PT Bintang Timur Niaga', 'channel' => 'Distributor', 'sub_channel' => 'Distributor Jawa Timur', 'contact_person' => 'Suharto Lim', 'phone' => '031-7491122', 'email' => 'procurement@bintangtimur.co.id', 'city' => 'Surabaya', 'payment_terms' => 30, 'credit_limit' => 450000000, 'is_oem_partner' => false, 'address' => 'Pergudangan Margomulyo Blok G-8, Surabaya'],
            ['code' => 'CUST-007', 'name' => 'CV Mitra Pesona Bandung', 'channel' => 'Distributor', 'sub_channel' => 'Distributor Jawa Barat', 'contact_person' => 'Rina Permata', 'phone' => '022-6034410', 'email' => 'mitrapesona@gmail.com', 'city' => 'Bandung', 'payment_terms' => 30, 'credit_limit' => 350000000, 'is_oem_partner' => false, 'address' => 'Jl. Soekarno Hatta No. 512, Bandung'],
            ['code' => 'CUST-008', 'name' => 'CV Sejahtera Abadi Solo', 'channel' => 'Distributor', 'sub_channel' => 'Distributor Solo Raya', 'contact_person' => 'Yusuf Prasetyo', 'phone' => '0271-642190', 'email' => 'sejahtera.solo@gmail.com', 'city' => 'Surakarta', 'payment_terms' => 21, 'credit_limit' => 250000000, 'is_oem_partner' => false, 'address' => 'Jl. Adi Sucipto No. 89, Solo'],
            ['code' => 'CUST-009', 'name' => 'Paquito Official — Tokopedia', 'channel' => 'Online', 'sub_channel' => 'Tokopedia', 'contact_person' => 'Tim E-Commerce Dinaco', 'phone' => '0811-2780-9001', 'email' => 'tokopedia@dinacograsia.co.id', 'city' => 'Semarang (Nasional)', 'payment_terms' => 7, 'credit_limit' => 200000000, 'is_oem_partner' => false, 'address' => 'Fulfillment Center Semarang'],
            ['code' => 'CUST-010', 'name' => 'Dinaco Beauty — Shopee Mall', 'channel' => 'Online', 'sub_channel' => 'Shopee', 'contact_person' => 'Tim E-Commerce Dinaco', 'phone' => '0811-2780-9002', 'email' => 'shopee@dinacograsia.co.id', 'city' => 'Semarang (Nasional)', 'payment_terms' => 7, 'credit_limit' => 200000000, 'is_oem_partner' => false, 'address' => 'Fulfillment Center Semarang'],
            ['code' => 'CUST-011', 'name' => 'Indomaret Private Label OEM', 'channel' => 'OEM', 'sub_channel' => 'Toll Manufacturing', 'contact_person' => 'Ir. Eko Prasetyo', 'phone' => '021-50897499', 'email' => 'oem.pl@indomaret-demo.co.id', 'city' => 'Jakarta', 'payment_terms' => 30, 'credit_limit' => 900000000, 'is_oem_partner' => true, 'oem_notes' => 'Kontrak maklon tahunan sabun batang & pengharum mobil merek Indomaret. MOQ 10.000 pcs/batch.', 'address' => 'Menara Indomaret PIK, Jakarta Utara'],
            ['code' => 'CUST-012', 'name' => 'Super Indo 365 Private Label OEM', 'channel' => 'OEM', 'sub_channel' => 'Toll Manufacturing', 'contact_person' => 'Anissa Rahma', 'phone' => '021-29293388', 'email' => 'pl365@superindo-demo.co.id', 'city' => 'Jakarta', 'payment_terms' => 30, 'credit_limit' => 700000000, 'is_oem_partner' => true, 'oem_notes' => 'Kontrak maklon seri 365 Body Wash Botanical 400ml & Toilet Ball.', 'address' => 'Menara Bidakara 2, Jakarta Selatan'],
        ];
        $customers = [];
        foreach ($customersDef as $cd) {
            $customers[$cd['code']] = Customer::create($cd);
        }

        // 7. Materials (18 Bahan Baku & Kemasan)
        $materialsDef = [
            ['code' => 'RM-001', 'name' => 'Soap Noodle 80/20 Palm Base', 'type' => 'Bahan Baku', 'category' => 'Soap Base', 'unit' => 'kg', 'sup' => 'SUP-001', 'cost' => 19500, 'min' => 800, 'shelf' => 24],
            ['code' => 'RM-002', 'name' => 'Fragrance Oil Wild Violet (France)', 'type' => 'Bahan Baku', 'category' => 'Fragrance', 'unit' => 'kg', 'sup' => 'SUP-002', 'cost' => 420000, 'min' => 40, 'shelf' => 18],
            ['code' => 'RM-003', 'name' => 'Fragrance Oil Spring Blossom', 'type' => 'Bahan Baku', 'category' => 'Fragrance', 'unit' => 'kg', 'sup' => 'SUP-002', 'cost' => 385000, 'min' => 35, 'shelf' => 18],
            ['code' => 'RM-004', 'name' => 'Fragrance Oil Garden Flower & Rose', 'type' => 'Bahan Baku', 'category' => 'Fragrance', 'unit' => 'kg', 'sup' => 'SUP-002', 'cost' => 395000, 'min' => 30, 'shelf' => 18],
            ['code' => 'RM-005', 'name' => 'Fine Perfume Essence Amber & Lilac', 'type' => 'Bahan Baku', 'category' => 'Fragrance', 'unit' => 'ltr', 'sup' => 'SUP-002', 'cost' => 680000, 'min' => 25, 'shelf' => 24],
            ['code' => 'RM-006', 'name' => 'Fragrance Fruit Apple / Lemon / Orange', 'type' => 'Bahan Baku', 'category' => 'Fragrance', 'unit' => 'kg', 'sup' => 'SUP-002', 'cost' => 275000, 'min' => 40, 'shelf' => 18],
            ['code' => 'RM-007', 'name' => 'Gliserin USP Cosmetic Grade', 'type' => 'Bahan Baku', 'category' => 'Active/Extract', 'unit' => 'kg', 'sup' => 'SUP-005', 'cost' => 28000, 'min' => 250, 'shelf' => 24],
            ['code' => 'RM-008', 'name' => 'SLES 70% Mild Surfactant', 'type' => 'Bahan Baku', 'category' => 'Surfactant', 'unit' => 'kg', 'sup' => 'SUP-001', 'cost' => 32000, 'min' => 350, 'shelf' => 24],
            ['code' => 'RM-009', 'name' => 'Shea Butter & Vitamin E Complex', 'type' => 'Bahan Baku', 'category' => 'Active/Extract', 'unit' => 'kg', 'sup' => 'SUP-005', 'cost' => 165000, 'min' => 60, 'shelf' => 12],
            ['code' => 'RM-010', 'name' => 'Ethanol Perfumery Denat 96%', 'type' => 'Bahan Baku', 'category' => 'Active/Extract', 'unit' => 'ltr', 'sup' => 'SUP-005', 'cost' => 26000, 'min' => 200, 'shelf' => 36],
            ['code' => 'RM-011', 'name' => 'Para-Dichlorobenzene Crystal (Kamper)', 'type' => 'Bahan Baku', 'category' => 'Soap Base', 'unit' => 'kg', 'sup' => 'SUP-005', 'cost' => 34000, 'min' => 300, 'shelf' => 24],
            ['code' => 'RM-012', 'name' => 'Carrageenan Gel Polymer Base', 'type' => 'Bahan Baku', 'category' => 'Active/Extract', 'unit' => 'kg', 'sup' => 'SUP-001', 'cost' => 88000, 'min' => 120, 'shelf' => 18],
            ['code' => 'PK-001', 'name' => 'Wrapper Laminasi Sabun Batang Premium', 'type' => 'Kemasan', 'category' => 'Packaging Primer', 'unit' => 'lbr', 'sup' => 'SUP-004', 'cost' => 320, 'min' => 12000, 'shelf' => 36],
            ['code' => 'PK-002', 'name' => 'Botol Pump 400ml Pearl White', 'type' => 'Kemasan', 'category' => 'Packaging Primer', 'unit' => 'btl', 'sup' => 'SUP-003', 'cost' => 3400, 'min' => 3000, 'shelf' => 48],
            ['code' => 'PK-003', 'name' => 'Botol Lotion 250ml Pastel Pink', 'type' => 'Kemasan', 'category' => 'Packaging Primer', 'unit' => 'btl', 'sup' => 'SUP-003', 'cost' => 2650, 'min' => 3000, 'shelf' => 48],
            ['code' => 'PK-004', 'name' => 'Botol Kaca EDP 50ml + Crimped Sprayer', 'type' => 'Kemasan', 'category' => 'Packaging Primer', 'unit' => 'btl', 'sup' => 'SUP-003', 'cost' => 7800, 'min' => 1500, 'shelf' => 60],
            ['code' => 'PK-005', 'name' => 'Cup Gel Air Freshener Mobil + Tutup', 'type' => 'Kemasan', 'category' => 'Packaging Primer', 'unit' => 'pcs', 'sup' => 'SUP-003', 'cost' => 1850, 'min' => 4000, 'shelf' => 48],
            ['code' => 'PK-006', 'name' => 'Inner Box, Label Stiker & Master Carton', 'type' => 'Kemasan', 'category' => 'Packaging Sekunder', 'unit' => 'pcs', 'sup' => 'SUP-004', 'cost' => 950, 'min' => 8000, 'shelf' => 48],
        ];
        $materials = [];
        foreach ($materialsDef as $md) {
            $materials[$md['code']] = Material::create([
                'code' => $md['code'],
                'name' => $md['name'],
                'type' => $md['type'],
                'category' => $md['category'],
                'unit_id' => $units[$md['unit']]->id,
                'default_supplier_id' => $suppliers[$md['sup']]->id,
                'unit_cost' => $md['cost'],
                'min_stock' => $md['min'],
                'shelf_life_months' => $md['shelf'],
                'is_active' => true,
            ]);
        }

        // 8. Products (16 — Paquito, Azano, Shunton, Home Care, OEM)
        $productsDef = [
            ['sku' => 'PAQ-BS-WV120', 'name' => 'Paquito Bar Soap Wild Violet 120gr', 'brand' => 'Paquito', 'cat' => 'Sabun Batang', 'aroma' => 'Wild Violet', 'size' => '120 gr', 'unit' => 'pcs', 'sell' => 9500, 'min' => 1500, 'oem' => false],
            ['sku' => 'PAQ-BS-SB120', 'name' => 'Paquito Bar Soap Spring Blossom 120gr', 'brand' => 'Paquito', 'cat' => 'Sabun Batang', 'aroma' => 'Spring Blossom', 'size' => '120 gr', 'unit' => 'pcs', 'sell' => 9500, 'min' => 1500, 'oem' => false],
            ['sku' => 'PAQ-BS-GF120', 'name' => 'Paquito Bar Soap Garden Flower 120gr', 'brand' => 'Paquito', 'cat' => 'Sabun Batang', 'aroma' => 'Garden Flower', 'size' => '120 gr', 'unit' => 'pcs', 'sell' => 9500, 'min' => 1200, 'oem' => false],
            ['sku' => 'PAQ-BL-SR250', 'name' => 'Paquito Body Lotion Silk Rose 250ml', 'brand' => 'Paquito', 'cat' => 'Body Care', 'aroma' => 'Silk Rose', 'size' => '250 ml', 'unit' => 'btl', 'sell' => 28500, 'min' => 600, 'oem' => false],
            ['sku' => 'PAQ-BW-VR400', 'name' => 'Paquito Liquid Body Wash Velvet Rose 400ml', 'brand' => 'Paquito', 'cat' => 'Body Care', 'aroma' => 'Velvet Rose', 'size' => '400 ml', 'unit' => 'btl', 'sell' => 34000, 'min' => 700, 'oem' => false],
            ['sku' => 'PAQ-PF-BL050', 'name' => 'Paquito Perfume EDP Rose Bloom 50ml', 'brand' => 'Paquito', 'cat' => 'Perfume', 'aroma' => 'Rose & Peony', 'size' => '50 ml', 'unit' => 'btl', 'sell' => 68000, 'min' => 400, 'oem' => false],
            ['sku' => 'AZA-BS-FC110', 'name' => 'Azano Bar Soap Fresh Cool 110gr', 'brand' => 'Azano', 'cat' => 'Sabun Batang', 'aroma' => 'Fresh Menthol', 'size' => '110 gr', 'unit' => 'pcs', 'sell' => 7500, 'min' => 1200, 'oem' => false],
            ['sku' => 'AZA-BW-AF400', 'name' => 'Azano Liquid Body Wash Active Fresh 400ml', 'brand' => 'Azano', 'cat' => 'Body Care', 'aroma' => 'Aqua Citrus', 'size' => '400 ml', 'unit' => 'btl', 'sell' => 29500, 'min' => 600, 'oem' => false],
            ['sku' => 'AZA-BC-GM200', 'name' => 'Azano Baby Care Gentle Milk Wash 200ml', 'brand' => 'Azano', 'cat' => 'Baby Care', 'aroma' => 'Chamomile Milk', 'size' => '200 ml', 'unit' => 'btl', 'sell' => 26000, 'min' => 500, 'oem' => false],
            ['sku' => 'SHU-PF-MA050', 'name' => 'Shunton Perfume EDP Midnight Amber 50ml', 'brand' => 'Shunton', 'cat' => 'Perfume', 'aroma' => 'Midnight Amber', 'size' => '50 ml', 'unit' => 'btl', 'sell' => 72000, 'min' => 350, 'oem' => false],
            ['sku' => 'SHU-BM-SL150', 'name' => 'Shunton Body Mist Soft Lilac 150ml', 'brand' => 'Shunton', 'cat' => 'Perfume', 'aroma' => 'Soft Lilac', 'size' => '150 ml', 'unit' => 'btl', 'sell' => 38000, 'min' => 450, 'oem' => false],
            ['sku' => 'HMC-AF-AP070', 'name' => 'Air Freshener Mobil Fresh Apple 70gr', 'brand' => 'Home Care', 'cat' => 'Air Freshener', 'aroma' => 'Fresh Apple', 'size' => '70 gr', 'unit' => 'pcs', 'sell' => 14500, 'min' => 800, 'oem' => false],
            ['sku' => 'HMC-AF-LM070', 'name' => 'Air Freshener Mobil Zesty Lemon 70gr', 'brand' => 'Home Care', 'cat' => 'Air Freshener', 'aroma' => 'Zesty Lemon', 'size' => '70 gr', 'unit' => 'pcs', 'sell' => 14500, 'min' => 800, 'oem' => false],
            ['sku' => 'HMC-AF-OR070', 'name' => 'Air Freshener Mobil Sweet Orange 70gr', 'brand' => 'Home Care', 'cat' => 'Air Freshener', 'aroma' => 'Sweet Orange', 'size' => '70 gr', 'unit' => 'pcs', 'sell' => 14500, 'min' => 700, 'oem' => false],
            ['sku' => 'HMC-TB-FL150', 'name' => 'Toilet Ball Kamper Floral 5-in-1 150gr', 'brand' => 'Home Care', 'cat' => 'Toilet Ball', 'aroma' => 'Floral Fresh', 'size' => '150 gr', 'unit' => 'pcs', 'sell' => 16000, 'min' => 900, 'oem' => false],
            ['sku' => 'OEM-IDM-BS100', 'name' => 'Indomaret Private Label Bar Soap Rose Milk 100gr', 'brand' => 'OEM', 'cat' => 'Sabun Batang', 'aroma' => 'Rose Milk', 'size' => '100 gr', 'unit' => 'pcs', 'sell' => 6200, 'min' => 1000, 'oem' => true, 'oem_cust' => 'CUST-011'],
            ['sku' => 'OEM-SPI-BW400', 'name' => 'Super Indo 365 Body Wash Botanical 400ml', 'brand' => 'OEM', 'cat' => 'Body Care', 'aroma' => 'Green Tea Botanical', 'size' => '400 ml', 'unit' => 'btl', 'sell' => 23500, 'min' => 600, 'oem' => true, 'oem_cust' => 'CUST-012'],
        ];
        $products = [];
        foreach ($productsDef as $pd) {
            $products[$pd['sku']] = Product::create([
                'sku' => $pd['sku'],
                'name' => $pd['name'],
                'brand' => $pd['brand'],
                'category' => $pd['cat'],
                'aroma_variant' => $pd['aroma'],
                'size_spec' => $pd['size'],
                'unit_id' => $units[$pd['unit']]->id,
                'selling_price' => $pd['sell'],
                'hpp_cost' => round($pd['sell'] * 0.56),
                'min_stock' => $pd['min'],
                'shelf_life_months' => 24,
                'is_oem' => $pd['oem'],
                'oem_customer_id' => isset($pd['oem_cust']) ? $customers[$pd['oem_cust']]->id : null,
                'is_active' => true,
            ]);
        }

        // 9. Formulas / BOMs (auto calculating HPP!)
        $bomRecipes = [
            'PAQ-BS-WV120' => ['yield' => 1000, 'labor' => 550000, 'oh' => 420000, 'ver' => 'v1.1', 'items' => [['RM-001', 118], ['RM-002', 2.4], ['RM-007', 4], ['PK-001', 1020], ['PK-006', 1000]]],
            'PAQ-BS-SB120' => ['yield' => 1000, 'labor' => 550000, 'oh' => 420000, 'ver' => 'v1.0', 'items' => [['RM-001', 118], ['RM-003', 2.4], ['RM-007', 4], ['PK-001', 1020], ['PK-006', 1000]]],
            'PAQ-BS-GF120' => ['yield' => 1000, 'labor' => 550000, 'oh' => 420000, 'ver' => 'v1.0', 'items' => [['RM-001', 118], ['RM-004', 2.3], ['RM-007', 4], ['PK-001', 1020], ['PK-006', 1000]]],
            'PAQ-BL-SR250' => ['yield' => 500, 'labor' => 680000, 'oh' => 520000, 'ver' => 'v1.0', 'items' => [['RM-007', 22], ['RM-009', 14], ['RM-004', 1.8], ['PK-003', 510], ['PK-006', 500]]],
            'PAQ-BW-VR400' => ['yield' => 500, 'labor' => 720000, 'oh' => 580000, 'ver' => 'v1.0', 'items' => [['RM-008', 65], ['RM-007', 16], ['RM-004', 2.5], ['PK-002', 510], ['PK-006', 500]]],
            'PAQ-PF-BL050' => ['yield' => 500, 'labor' => 850000, 'oh' => 650000, 'ver' => 'v1.2', 'items' => [['RM-010', 22], ['RM-005', 4.5], ['PK-004', 510], ['PK-006', 500]]],
            'AZA-BS-FC110' => ['yield' => 1000, 'labor' => 500000, 'oh' => 380000, 'ver' => 'v1.0', 'items' => [['RM-001', 108], ['RM-003', 1.8], ['PK-001', 1020], ['PK-006', 1000]]],
            'AZA-BW-AF400' => ['yield' => 500, 'labor' => 680000, 'oh' => 520000, 'ver' => 'v1.0', 'items' => [['RM-008', 58], ['RM-007', 12], ['RM-006', 2.2], ['PK-002', 510], ['PK-006', 500]]],
            'SHU-PF-MA050' => ['yield' => 400, 'labor' => 750000, 'oh' => 580000, 'ver' => 'v1.0', 'items' => [['RM-010', 18], ['RM-005', 4.2], ['PK-004', 408], ['PK-006', 400]]],
            'HMC-AF-AP070' => ['yield' => 1000, 'labor' => 480000, 'oh' => 390000, 'ver' => 'v1.0', 'items' => [['RM-012', 18], ['RM-006', 6.5], ['PK-005', 1020], ['PK-006', 1000]]],
            'HMC-TB-FL150' => ['yield' => 1000, 'labor' => 450000, 'oh' => 360000, 'ver' => 'v1.0', 'items' => [['RM-011', 148], ['RM-004', 1.6], ['PK-006', 1020]]],
            'OEM-IDM-BS100' => ['yield' => 2000, 'labor' => 820000, 'oh' => 620000, 'ver' => 'v1.0', 'items' => [['RM-001', 196], ['RM-004', 3.2], ['RM-007', 6], ['PK-001', 2040], ['PK-006', 2000]]],
            'OEM-SPI-BW400' => ['yield' => 1000, 'labor' => 1150000, 'oh' => 880000, 'ver' => 'v1.0', 'items' => [['RM-008', 120], ['RM-007', 24], ['RM-003', 3.5], ['PK-002', 1020], ['PK-006', 1000]]],
        ];

        $boms = [];
        // Archived v1.0 for Paquito Wild Violet to show versioning!
        $wvOld = Bom::create([
            'code' => 'BOM-PAQBSWV-V10',
            'product_id' => $products['PAQ-BS-WV120']->id,
            'version' => 'v1.0',
            'batch_yield' => 1000,
            'labor_cost' => 540000,
            'overhead_cost' => 400000,
            'material_cost_total' => 4750000,
            'hpp_per_unit' => 5690,
            'status' => 'Arsip',
            'effective_date' => now()->subMonths(9)->toDateString(),
            'notes' => 'Formula awal sebelum peningkatan konsentrasi fragrance Wild Violet +8%.',
        ]);
        BomItem::create(['bom_id' => $wvOld->id, 'material_id' => $materials['RM-001']->id, 'quantity' => 120, 'unit_cost_snapshot' => 19500, 'subtotal_cost' => 2340000]);

        foreach ($bomRecipes as $sku => $rec) {
            $prod = $products[$sku];
            $bom = Bom::create([
                'code' => 'BOM-' . strtoupper(substr(str_replace('-', '', $sku), 0, 8)) . '-' . strtoupper(str_replace('.', '', $rec['ver'])),
                'product_id' => $prod->id,
                'version' => $rec['ver'],
                'batch_yield' => $rec['yield'],
                'labor_cost' => $rec['labor'],
                'overhead_cost' => $rec['oh'],
                'status' => 'Aktif',
                'effective_date' => now()->subMonths(5)->toDateString(),
                'notes' => 'Formula standar produksi PT Dinaco Grasia Semarang.',
            ]);
            $matTotal = 0;
            foreach ($rec['items'] as [$mCode, $qty]) {
                $m = $materials[$mCode];
                $sub = round($qty * (float) $m->unit_cost, 2);
                $matTotal += $sub;
                BomItem::create([
                    'bom_id' => $bom->id,
                    'material_id' => $m->id,
                    'quantity' => $qty,
                    'unit_cost_snapshot' => $m->unit_cost,
                    'subtotal_cost' => $sub,
                ]);
            }
            $hpp = round(($matTotal + $rec['labor'] + $rec['oh']) / $rec['yield'], 2);
            $bom->update(['material_cost_total' => $matTotal, 'hpp_per_unit' => $hpp]);
            $prod->update(['hpp_cost' => $hpp]);
            $boms[$sku] = $bom;
        }

        // 10. Stock Batches (Materials & Finished Goods) — deliberately include low-stock & near-expiry!
        $lowStockMatCodes = ['RM-002', 'RM-009', 'PK-004']; // Deliberately below min_stock!
        foreach ($materials as $code => $mat) {
            $wh = $mat->type === 'Kemasan' ? $whPkg : $whRm;
            $qty = in_array($code, $lowStockMatCodes, true)
                ? round((float) $mat->min_stock * 0.55)
                : round((float) $mat->min_stock * 3.4);

            $exp = match ($code) {
                'RM-009' => now()->addDays(22)->toDateString(), // Near expiry alert!
                'RM-002' => now()->addDays(42)->toDateString(), // Near expiry alert!
                default => now()->addMonths(rand(10, 22))->toDateString(),
            };

            $batch = StockBatch::create([
                'item_type' => 'material',
                'material_id' => $mat->id,
                'warehouse_id' => $wh->id,
                'batch_number' => 'LOT-' . str_replace('-', '', $code) . '-01',
                'manufactured_at' => now()->subMonths(3)->toDateString(),
                'expired_at' => $exp,
                'initial_qty' => $qty + 200,
                'current_qty' => $qty,
                'unit_cost' => $mat->unit_cost,
                'source_type' => 'GRN',
                'source_ref' => 'GRN-OPENING',
                'status' => 'Tersedia',
            ]);

            StockMovement::create([
                'movement_number' => $docNum->next('MOV'),
                'movement_date' => now()->subMonths(3),
                'item_type' => 'material',
                'material_id' => $mat->id,
                'warehouse_id' => $wh->id,
                'stock_batch_id' => $batch->id,
                'direction' => 'IN',
                'movement_type' => 'IN_GRN',
                'quantity' => $qty,
                'unit_cost' => $mat->unit_cost,
                'balance_after' => $qty,
                'reference_type' => 'OPENING',
                'reference_number' => 'SALDO-AWAL',
                'notes' => 'Saldo awal gudang bahan baku/kemasan',
                'user_id' => $users['Gudang']->id,
            ]);
        }

        // Finished goods batches (2 batches per popular product to showcase FEFO!)
        $lowStockProdSkus = ['PAQ-PF-BL050', 'HMC-AF-OR070'];
        $nearExpirySkus = [
            'PAQ-BS-GF120' => 16,
            'AZA-BC-GM200' => 31,
            'HMC-AF-LM070' => 49,
        ];

        foreach ($products as $sku => $prod) {
            $isLow = in_array($sku, $lowStockProdSkus, true);
            $qtyMain = $isLow ? round((float) $prod->min_stock * 0.6) : round((float) $prod->min_stock * 2.6);

            // Older batch (FEFO priority 1)
            $daysExp1 = $nearExpirySkus[$sku] ?? rand(240, 420);
            $b1Qty = $isLow ? $qtyMain : round($qtyMain * 0.35);
            $b1 = StockBatch::create([
                'item_type' => 'product',
                'product_id' => $prod->id,
                'warehouse_id' => $whFg->id,
                'batch_number' => $docNum->next('BATCH', now()->subMonths(4)->format('Ym')),
                'manufactured_at' => now()->subMonths(4)->toDateString(),
                'expired_at' => now()->addDays($daysExp1)->toDateString(),
                'initial_qty' => $b1Qty + 400,
                'current_qty' => $b1Qty,
                'unit_cost' => $prod->hpp_cost,
                'source_type' => 'WO',
                'source_ref' => 'WO-HIST',
                'status' => 'Tersedia',
            ]);

            StockMovement::create([
                'movement_number' => $docNum->next('MOV'),
                'movement_date' => now()->subMonths(2),
                'item_type' => 'product',
                'product_id' => $prod->id,
                'warehouse_id' => $whFg->id,
                'stock_batch_id' => $b1->id,
                'direction' => 'IN',
                'movement_type' => 'IN_PRODUCTION',
                'quantity' => $b1Qty,
                'unit_cost' => $prod->hpp_cost,
                'balance_after' => $b1Qty,
                'reference_type' => 'WO',
                'reference_number' => 'WO-HIST',
                'notes' => 'Stok batch produksi sebelumnya',
                'user_id' => $users['Produksi']->id,
            ]);

            if (! $isLow) {
                $b2Qty = $qtyMain - $b1Qty;
                StockBatch::create([
                    'item_type' => 'product',
                    'product_id' => $prod->id,
                    'warehouse_id' => $whFg->id,
                    'batch_number' => $docNum->next('BATCH', now()->subMonth()->format('Ym')),
                    'manufactured_at' => now()->subDays(18)->toDateString(),
                    'expired_at' => now()->addMonths(23)->toDateString(),
                    'initial_qty' => $b2Qty,
                    'current_qty' => $b2Qty,
                    'unit_cost' => $prod->hpp_cost,
                    'source_type' => 'WO',
                    'source_ref' => 'WO-RECENT',
                    'status' => 'Tersedia',
                ]);
            }
        }

        // Sample Stock Opname
        $sampleBatch = StockBatch::where('item_type', 'product')->first();
        if ($sampleBatch) {
            $opn = StockOpname::create([
                'opname_number' => $docNum->next('OPN'),
                'opname_date' => now()->subDays(9)->toDateString(),
                'warehouse_id' => $whFg->id,
                'status' => 'Selesai',
                'notes' => 'Stock opname berkala rak produk Paquito',
                'created_by' => $users['Gudang']->id,
            ]);
            StockOpnameItem::create([
                'stock_opname_id' => $opn->id,
                'stock_batch_id' => $sampleBatch->id,
                'item_type' => 'product',
                'product_id' => $sampleBatch->product_id,
                'system_qty' => $sampleBatch->current_qty,
                'physical_qty' => $sampleBatch->current_qty,
                'difference_qty' => 0,
                'notes' => 'Sesuai fisik rak A-02',
            ]);
        }

        // 11. Bank Accounts
        $bankBca = BankAccount::create([
            'code' => '1112',
            'name' => 'BCA KCU Pemuda Semarang (Operasional)',
            'bank_name' => 'Bank Central Asia',
            'account_number' => '009-388-1920',
            'type' => 'Bank',
            'balance' => 1285400000,
        ]);
        $bankMandiri = BankAccount::create([
            'code' => '1113',
            'name' => 'Bank Mandiri Giro OEM & Modern Trade',
            'bank_name' => 'Bank Mandiri',
            'account_number' => '135-00-8829104-2',
            'type' => 'Bank',
            'balance' => 842750000,
        ]);
        $kasKecil = BankAccount::create([
            'code' => '1111',
            'name' => 'Kas Kecil Pabrik Semarang',
            'bank_name' => 'Tunai Kantor',
            'account_number' => null,
            'type' => 'Kas',
            'balance' => 48500000,
        ]);

        // 12. Purchasing (PR, PO, GRN, Payables)
        $prItems = [
            ['RM-002', 60, 'Produksi', 'Menunggu', 'Stok Fragrance Wild Violet di bawah minimum'],
            ['RM-009', 80, 'Produksi', 'Disetujui', 'Persiapan batch Paquito Body Lotion'],
            ['PK-004', 2500, 'Gudang & Logistik', 'Disetujui', 'Restock botol kaca EDP 50ml'],
            ['RM-001', 2000, 'Produksi', 'Dipesan', 'Kebutuhan sabun batang & OEM Indomaret'],
            ['PK-001', 25000, 'Gudang & Logistik', 'Dipesan', 'Wrapper laminasi Paquito & Azano'],
        ];
        foreach ($prItems as $idx => [$mCode, $qty, $dept, $st, $note]) {
            $m = $materials[$mCode];
            PurchaseRequest::create([
                'pr_number' => $docNum->next('PR'),
                'request_date' => now()->subDays(12 - $idx * 2)->toDateString(),
                'needed_date' => now()->addDays(5 + $idx)->toDateString(),
                'department' => $dept,
                'material_id' => $m->id,
                'quantity' => $qty,
                'estimated_cost' => $qty * (float) $m->unit_cost,
                'status' => $st,
                'notes' => $note,
                'requested_by' => $users['Produksi']->id,
            ]);
        }

        $poConfigs = [
            ['SUP-001', $whRm, [['RM-001', 2500], ['RM-008', 600]], 'Diterima', 42, 'Lunas'],
            ['SUP-002', $whRm, [['RM-002', 45], ['RM-003', 40], ['RM-005', 20]], 'Diterima', 28, 'Lunas'],
            ['SUP-003', $whPkg, [['PK-002', 6000], ['PK-003', 5000]], 'Diterima', 19, 'Belum Lunas'],
            ['SUP-004', $whPkg, [['PK-001', 35000], ['PK-006', 18000]], 'Diterima', 38, 'Jatuh Tempo'],
            ['SUP-005', $whRm, [['RM-007', 400], ['RM-011', 500]], 'Diterima', 10, 'Belum Lunas'],
            // Open POs ready for live 1-click GRN demo!
            ['SUP-002', $whRm, [['RM-002', 50], ['RM-004', 35]], 'Dikirim', 2, null],
            ['SUP-003', $whPkg, [['PK-004', 2500], ['PK-005', 4500]], 'Dikirim', 1, null],
        ];

        foreach ($poConfigs as [$supCode, $wh, $lines, $poStatus, $daysAgo, $apStatus]) {
            $sup = $suppliers[$supCode];
            $oDate = now()->subDays($daysAgo);
            $po = PurchaseOrder::create([
                'po_number' => $docNum->next('PO', $oDate->format('Ym')),
                'order_date' => $oDate->toDateString(),
                'expected_date' => $oDate->copy()->addDays(5)->toDateString(),
                'supplier_id' => $sup->id,
                'warehouse_id' => $wh->id,
                'status' => $poStatus,
                'notes' => 'Pengiriman ke PT Dinaco Grasia Terboyo Semarang.',
                'created_by' => $users['Admin']->id,
            ]);

            $sub = 0;
            $poItems = [];
            foreach ($lines as [$mCode, $qty]) {
                $m = $materials[$mCode];
                $lSub = round($qty * (float) $m->unit_cost, 2);
                $sub += $lSub;
                $poItems[] = PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'material_id' => $m->id,
                    'quantity' => $qty,
                    'received_qty' => $poStatus === 'Diterima' ? $qty : 0,
                    'unit_price' => $m->unit_cost,
                    'subtotal' => $lSub,
                ]);
            }
            $tax = round($sub * 0.11, 2);
            $tot = $sub + $tax;
            $po->update(['subtotal' => $sub, 'tax_amount' => $tax, 'total_amount' => $tot]);

            if ($poStatus === 'Diterima') {
                $rDate = $oDate->copy()->addDays(3);
                $grn = GoodsReceipt::create([
                    'grn_number' => $docNum->next('GRN', $rDate->format('Ym')),
                    'receipt_date' => $rDate->toDateString(),
                    'purchase_order_id' => $po->id,
                    'supplier_id' => $sup->id,
                    'warehouse_id' => $wh->id,
                    'delivery_note_ref' => 'SJ-' . $supCode . '-' . $rDate->format('md'),
                    'total_amount' => $tot,
                    'status' => 'Diterima',
                    'received_by' => $users['Gudang']->id,
                ]);
                foreach ($poItems as $pi) {
                    GoodsReceiptItem::create([
                        'goods_receipt_id' => $grn->id,
                        'purchase_order_item_id' => $pi->id,
                        'material_id' => $pi->material_id,
                        'received_qty' => $pi->quantity,
                        'unit_price' => $pi->unit_price,
                        'batch_number' => 'LOT-' . $rDate->format('ymd') . '-' . $pi->material_id,
                        'expired_at' => $rDate->copy()->addMonths(18)->toDateString(),
                    ]);
                }

                $due = $apStatus === 'Jatuh Tempo' ? now()->subDays(5) : $rDate->copy()->addDays($sup->payment_terms);
                $paid = $apStatus === 'Lunas' ? $tot : 0;
                SupplierPayable::create([
                    'payable_number' => $docNum->next('AP', $rDate->format('Ym')),
                    'supplier_id' => $sup->id,
                    'goods_receipt_id' => $grn->id,
                    'purchase_order_id' => $po->id,
                    'invoice_ref' => 'INV-SUP-' . $rDate->format('md'),
                    'issue_date' => $rDate->toDateString(),
                    'due_date' => $due->toDateString(),
                    'total_amount' => $tot,
                    'paid_amount' => $paid,
                    'status' => $apStatus,
                ]);
            }
        }

        // 13. Production Plans, Work Orders (13 WOs incl. OEM!) & QC Inspections
        $planDefs = [
            ['PAQ-BS-WV120', 25000, 18500, 'Tinggi', false, null, 'Berjalan'],
            ['PAQ-BW-VR400', 8000, 6200, 'Normal', false, null, 'Berjalan'],
            ['OEM-IDM-BS100', 20000, 12000, 'Mendesak', true, 'CUST-011', 'Berjalan'],
            ['OEM-SPI-BW400', 10000, 5000, 'Tinggi', true, 'CUST-012', 'Berjalan'],
            ['HMC-AF-AP070', 12000, 12000, 'Normal', false, null, 'Selesai'],
            ['PAQ-PF-BL050', 4000, 1500, 'Tinggi', false, null, 'Direncanakan'],
        ];
        $plans = [];
        foreach ($planDefs as [$sku, $tgt, $done, $prio, $isOem, $oemCust, $st]) {
            $plans[$sku] = ProductionPlan::create([
                'plan_number' => $docNum->next('PLN'),
                'period_month' => now()->translatedFormat('F Y'),
                'product_id' => $products[$sku]->id,
                'target_qty' => $tgt,
                'produced_qty' => $done,
                'priority' => $prio,
                'is_oem' => $isOem,
                'oem_customer_id' => $oemCust ? $customers[$oemCust]->id : null,
                'status' => $st,
                'notes' => $isOem ? 'Jadwal kontrak OEM sesuai SLA pengiriman DC klien.' : 'Target stok distribusi nasional.',
            ]);
        }

        $woDefs = [
            // Completed WOs
            ['PAQ-BS-WV120', 3000, 2975, 25, 'Selesai', 26, false, null, null, 'Lolos'],
            ['PAQ-BS-SB120', 2500, 2480, 20, 'Selesai', 22, false, null, null, 'Lolos'],
            ['PAQ-BL-SR250', 1500, 1490, 10, 'Selesai', 18, false, null, null, 'Lolos'],
            ['AZA-BW-AF400', 1200, 1185, 15, 'Selesai', 15, false, null, null, 'Lolos'],
            ['HMC-AF-AP070', 2000, 1980, 20, 'Selesai', 12, false, null, null, 'Lolos'],
            ['OEM-IDM-BS100', 5000, 4960, 40, 'Selesai', 9, true, 'CUST-011', 'Emboss logo Indomaret, berat 100gr ±2gr, karton isi 72 pcs, sertifikat COA & Halal.', 'Lolos'],
            ['HMC-TB-FL150', 2500, 2470, 30, 'Selesai', 7, false, null, null, 'Lolos'],
            // QC Stage (ready for 1-click QC & Selesai in demo!)
            ['PAQ-BS-WV120', 2000, 0, 0, 'QC', 2, false, null, null, 'Menunggu'],
            ['OEM-SPI-BW400', 2500, 0, 0, 'QC', 1, true, 'CUST-012', 'Botol HDPE 400ml 365 Super Indo, pump putih mutiara, label BPOM Private Label NA1826.', 'Menunggu'],
            ['SHU-PF-MA050', 800, 0, 0, 'QC', 3, false, null, null, 'Tahan'],
            // Berjalan (In Progress today!)
            ['PAQ-BW-VR400', 1500, 0, 0, 'Berjalan', 0, false, null, null, null],
            ['OEM-IDM-BS100', 4000, 0, 0, 'Berjalan', 0, true, 'CUST-011', 'Repeat Order Batch Des — Indomaret Rose Milk 100gr, pengiriman DC Semarang & Surabaya.', null],
            // Draft (Ready to Start in demo!)
            ['PAQ-PF-BL050', 1000, 0, 0, 'Draft', 0, false, null, null, null],
            ['HMC-AF-LM070', 1500, 0, 0, 'Draft', 0, false, null, null, null],
        ];

        foreach ($woDefs as [$sku, $planQty, $goodQty, $rejQty, $status, $daysAgo, $isOem, $oemCust, $oemSpec, $qcStatus]) {
            $prod = $products[$sku];
            $bom = $boms[$sku] ?? null;
            $sDate = now()->subDays($daysAgo);
            $batchNo = $docNum->next('BATCH', $sDate->format('Ym'));

            $wo = WorkOrder::create([
                'wo_number' => $docNum->next('WO', $sDate->format('Ym')),
                'production_plan_id' => $plans[$sku]->id ?? null,
                'product_id' => $prod->id,
                'bom_id' => $bom?->id,
                'warehouse_material_id' => $whRm->id,
                'warehouse_finished_id' => $whFg->id,
                'planned_qty' => $planQty,
                'good_qty' => $goodQty,
                'reject_qty' => $rejQty,
                'batch_number' => $batchNo,
                'planned_start_date' => $sDate->toDateString(),
                'planned_end_date' => $sDate->copy()->addDays(2)->toDateString(),
                'actual_completed_at' => $status === 'Selesai' ? $sDate->copy()->addDays(1) : null,
                'status' => $status,
                'materials_consumed' => $status === 'Selesai',
                'is_oem' => $isOem,
                'oem_customer_id' => $oemCust ? $customers[$oemCust]->id : null,
                'oem_spec' => $oemSpec,
                'estimated_hpp_total' => round($planQty * (float) $prod->hpp_cost, 2),
                'notes' => $isOem ? 'Prioritas lini OEM dengan pengawasan ketat QC.' : 'Produksi rutin sesuai BOM aktif.',
                'created_by' => $users['Produksi']->id,
            ]);

            if ($bom) {
                $ratio = $planQty / max(1, (float) $bom->batch_yield);
                foreach ($bom->items as $bi) {
                    $need = round((float) $bi->quantity * $ratio, 2);
                    WorkOrderMaterial::create([
                        'work_order_id' => $wo->id,
                        'material_id' => $bi->material_id,
                        'planned_qty' => $need,
                        'actual_qty' => $status === 'Selesai' ? $need : 0,
                        'unit_cost' => $bi->unit_cost_snapshot,
                    ]);
                }
            }

            if ($qcStatus) {
                $isHold = $qcStatus === 'Tahan';
                QcInspection::create([
                    'qc_number' => $docNum->next('QC', $sDate->format('Ym')),
                    'work_order_id' => $wo->id,
                    'product_id' => $prod->id,
                    'batch_number' => $batchNo,
                    'inspection_date' => $sDate->copy()->addDay()->min(now())->toDateString(),
                    'sample_size' => 15,
                    'aroma_pass' => true,
                    'aroma_note' => 'Aroma sesuai standar master sample R&D',
                    'texture_pass' => ! $isHold,
                    'texture_note' => $isHold ? 'Perlu pengecekan ulang kejernihan larutan parfum' : 'Tekstur halus, homogen & stabil',
                    'weight_pass' => true,
                    'weight_measured' => $prod->size_spec . ' (±0.8%)',
                    'packaging_pass' => true,
                    'packaging_note' => 'Segel rapi, kode batch & ED tercetak tajam',
                    'status' => $qcStatus,
                    'inspector_name' => 'Siti Nurhaliza (QC Lead)',
                    'summary_notes' => $isHold ? 'Ditahan sementara untuk uji stabilitas 24 jam.' : ($qcStatus === 'Lolos' ? 'Lolos seluruh 4 parameter mutu. Rilis ke gudang barang jadi.' : 'Sampel sedang dalam proses uji lab.'),
                ]);
            }
        }

        // 14. Sales Quotations (5)
        $qtDefs = [
            ['CUST-001', 'Modern Trade', 'Disetujui', [['PAQ-BS-WV120', 4000], ['PAQ-BW-VR400', 800]]],
            ['CUST-011', 'OEM', 'Terkirim', [['OEM-IDM-BS100', 10000]]],
            ['CUST-006', 'Distributor', 'Terkirim', [['AZA-BS-FC110', 3000], ['HMC-AF-AP070', 1200]]],
            ['CUST-002', 'Modern Trade', 'Dikonversi', [['PAQ-BL-SR250', 900], ['PAQ-PF-BL050', 400]]],
            ['CUST-012', 'OEM', 'Disetujui', [['OEM-SPI-BW400', 5000]]],
        ];
        foreach ($qtDefs as $i => [$cCode, $ch, $st, $qItems]) {
            $cust = $customers[$cCode];
            $qDate = now()->subDays(14 - $i * 2);
            $qt = SalesQuotation::create([
                'quotation_number' => $docNum->next('QT', $qDate->format('Ym')),
                'quotation_date' => $qDate->toDateString(),
                'valid_until' => $qDate->copy()->addDays(21)->toDateString(),
                'customer_id' => $cust->id,
                'channel' => $ch,
                'status' => $st,
                'notes' => 'Penawaran resmi PT Dinaco Grasia, harga belum termasuk PPN 11%.',
                'created_by' => $users['Sales']->id,
            ]);
            $sub = 0;
            foreach ($qItems as [$sku, $qty]) {
                $p = $products[$sku];
                $ls = round($qty * (float) $p->selling_price, 2);
                $sub += $ls;
                SalesQuotationItem::create([
                    'sales_quotation_id' => $qt->id,
                    'product_id' => $p->id,
                    'quantity' => $qty,
                    'unit_price' => $p->selling_price,
                    'discount_percent' => 0,
                    'subtotal' => $ls,
                ]);
            }
            $tax = round($sub * 0.11, 2);
            $qt->update(['subtotal' => $sub, 'tax_amount' => $tax, 'total_amount' => $sub + $tax]);
        }

        // 15. Rich 6-Month Sales Orders, Delivery Orders, Invoices, Cash & Journals!
        $customerPool = array_values($customers);
        $productPool = array_values($products);
        $totalOverdueSeeded = 0;

        for ($monthsBack = 5; $monthsBack >= 0; $monthsBack--) {
            $monthCarbon = now()->subMonths($monthsBack);
            // Growing volume across 6 months (5 orders in month -5 up to 8 orders in current month)
            $ordersInMonth = $monthsBack === 0 ? 7 : (5 + (5 - $monthsBack) % 3);

            for ($k = 1; $k <= $ordersInMonth; $k++) {
                $day = $monthsBack === 0
                    ? max(1, min((int) now()->day, (int) round(($k / ($ordersInMonth + 1)) * max(1, (int) now()->day))))
                    : min(26, $k * 4);
                $orderDate = $monthCarbon->copy()->setDay($day);

                $cust = $customerPool[($monthsBack * 7 + $k * 3) % count($customerPool)];
                $isCurrentRecent = ($monthsBack === 0 && $k >= $ordersInMonth - 1);
                $isPendingInvoiceDo = ($monthsBack === 0 && $k === $ordersInMonth - 2);

                $soStatus = $isCurrentRecent ? 'Dikonfirmasi' : ($isPendingInvoiceDo ? 'Dikirim' : 'Selesai');

                $so = SalesOrder::create([
                    'so_number' => $docNum->next('SO', $orderDate->format('Ym')),
                    'order_date' => $orderDate->toDateString(),
                    'delivery_date' => $orderDate->copy()->addDays(2)->toDateString(),
                    'customer_id' => $cust->id,
                    'channel' => $cust->channel,
                    'marketplace_name' => $cust->channel === 'Online' ? $cust->sub_channel : null,
                    'warehouse_id' => $whFg->id,
                    'tax_rate' => 11.00,
                    'status' => $soStatus,
                    'po_customer_ref' => 'PO-' . strtoupper(substr($cust->code, -3)) . '-' . $orderDate->format('md') . $k,
                    'notes' => 'Pesanan rutin channel ' . $cust->channel,
                    'created_by' => $users['Sales']->id,
                ]);

                // Pick 2-3 realistic products matching customer channel
                $picked = [];
                if ($cust->channel === 'OEM') {
                    $picked[] = $cust->code === 'CUST-011' ? $products['OEM-IDM-BS100'] : $products['OEM-SPI-BW400'];
                    $picked[] = $products['PAQ-BS-WV120'];
                } else {
                    $pIdx = ($monthsBack * 5 + $k * 2) % 15;
                    $picked[] = $productPool[$pIdx];
                    $picked[] = $productPool[($pIdx + 3) % 15];
                    if ($k % 2 === 0) {
                        $picked[] = $productPool[($pIdx + 6) % 15];
                    }
                }

                $sub = 0;
                $totalCogs = 0;
                $soItems = [];
                foreach ($picked as $p) {
                    // Larger quantities for modern trade & OEM
                    $baseQty = match ($cust->channel) {
                        'OEM' => rand(18, 32) * 100,
                        'Modern Trade' => rand(8, 18) * 100,
                        'Distributor' => rand(6, 14) * 100,
                        default => rand(2, 6) * 50,
                    };
                    // Slight growth multiplier for more recent months
                    $qty = (int) round($baseQty * (1 + (5 - $monthsBack) * 0.08));
                    $lineSub = round($qty * (float) $p->selling_price, 2);
                    $sub += $lineSub;
                    $totalCogs += round($qty * (float) $p->hpp_cost, 2);

                    $soItems[] = SalesOrderItem::create([
                        'sales_order_id' => $so->id,
                        'product_id' => $p->id,
                        'quantity' => $qty,
                        'delivered_qty' => $soStatus === 'Dikonfirmasi' ? 0 : $qty,
                        'unit_price' => $p->selling_price,
                        'hpp_snapshot' => $p->hpp_cost,
                        'subtotal' => $lineSub,
                    ]);
                }

                $tax = round($sub * 0.11, 2);
                $tot = $sub + $tax;
                $so->update(['subtotal' => $sub, 'tax_amount' => $tax, 'total_amount' => $tot]);

                if ($soStatus !== 'Dikonfirmasi') {
                    $doDate = $orderDate->copy()->addDays(1);
                    $do = DeliveryOrder::create([
                        'do_number' => $docNum->next('DO', $doDate->format('Ym')),
                        'delivery_date' => $doDate->toDateString(),
                        'sales_order_id' => $so->id,
                        'customer_id' => $cust->id,
                        'warehouse_id' => $whFg->id,
                        'driver_name' => $k % 2 === 0 ? 'Budi Santoso' : 'Slamet Riyadi',
                        'vehicle_number' => $k % 2 === 0 ? 'H 8421 DG' : 'H 9104 CG',
                        'status' => $isPendingInvoiceDo ? 'Dikirim' : 'Diterima',
                        'stock_deducted' => true,
                        'notes' => 'Pengiriman FEFO dari Gudang Barang Jadi Semarang',
                        'created_by' => $users['Gudang']->id,
                    ]);

                    foreach ($soItems as $si) {
                        $batch = StockBatch::where('item_type', 'product')->where('product_id', $si->product_id)->orderBy('expired_at')->first();
                        DeliveryOrderItem::create([
                            'delivery_order_id' => $do->id,
                            'sales_order_item_id' => $si->id,
                            'product_id' => $si->product_id,
                            'quantity' => $si->quantity,
                            'batch_allocations' => $batch ? [[
                                'batch_id' => $batch->id,
                                'batch_number' => $batch->batch_number,
                                'expired_at' => $batch->expired_at?->format('Y-m-d'),
                                'qty' => (float) $si->quantity,
                            ]] : [],
                        ]);
                    }

                    // Create Invoice for completed orders (leave 1 DO without invoice for 1-click demo!)
                    if (! $isPendingInvoiceDo) {
                        $invDate = $doDate->copy();
                        $dueDate = $invDate->copy()->addDays($cust->payment_terms);

                        // Decide realistic payment status (make 4 overdue!)
                        if ($monthsBack >= 2) {
                            $invStatus = 'Lunas';
                            $paidAmt = $tot;
                        } elseif ($monthsBack === 1 && $totalOverdueSeeded < 4) {
                            $dueDate = now()->subDays(rand(4, 18));
                            $invStatus = 'Terkirim'; // Will automatically flip to 'Jatuh Tempo' via AutomationService!
                            $paidAmt = $totalOverdueSeeded === 1 ? round($tot * 0.4, 2) : 0;
                            if ($paidAmt > 0) {
                                $invStatus = 'Dibayar Sebagian';
                            }
                            $totalOverdueSeeded++;
                        } elseif ($monthsBack === 1) {
                            $invStatus = 'Lunas';
                            $paidAmt = $tot;
                        } else {
                            // Current month mix
                            if ($k <= 2) {
                                $invStatus = 'Lunas';
                                $paidAmt = $tot;
                            } elseif ($k === 3) {
                                $invStatus = 'Dibayar Sebagian';
                                $paidAmt = round($tot * 0.5, 2);
                            } else {
                                $invStatus = 'Terkirim';
                                $paidAmt = 0;
                            }
                        }

                        $inv = Invoice::create([
                            'invoice_number' => $docNum->next('INV', $invDate->format('Ym')),
                            'invoice_date' => $invDate->toDateString(),
                            'due_date' => $dueDate->toDateString(),
                            'customer_id' => $cust->id,
                            'sales_order_id' => $so->id,
                            'delivery_order_id' => $do->id,
                            'subtotal' => $sub,
                            'tax_rate' => 11.00,
                            'tax_amount' => $tax,
                            'total_amount' => $tot,
                            'paid_amount' => $paidAmt,
                            'status' => $invStatus,
                            'notes' => 'Terima kasih atas kepercayaan Anda pada produk PT Dinaco Grasia.',
                            'created_by' => $users['Finance']->id,
                        ]);

                        foreach ($soItems as $si) {
                            InvoiceItem::create([
                                'invoice_id' => $inv->id,
                                'product_id' => $si->product_id,
                                'description' => $si->product->name,
                                'quantity' => $si->quantity,
                                'unit_price' => $si->unit_price,
                                'subtotal' => $si->subtotal,
                            ]);
                        }

                        // Journal Sales + COGS for authentic P&L!
                        $je = JournalEntry::create([
                            'journal_number' => $docNum->next('JRN', $invDate->format('Ym')),
                            'entry_date' => $invDate->toDateString(),
                            'description' => "Penjualan {$inv->invoice_number} — {$cust->name}",
                            'reference_number' => $inv->invoice_number,
                            'total_debit' => $tot + $totalCogs,
                            'total_credit' => $tot + $totalCogs,
                            'created_by' => $users['Finance']->id,
                        ]);
                        JournalLine::insert([
                            ['journal_entry_id' => $je->id, 'account_code' => '1120', 'account_name' => 'Piutang Usaha', 'account_type' => 'Aset', 'debit' => $tot, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                            ['journal_entry_id' => $je->id, 'account_code' => '4110', 'account_name' => 'Pendapatan Penjualan Produk', 'account_type' => 'Pendapatan', 'debit' => 0, 'credit' => $sub, 'created_at' => now(), 'updated_at' => now()],
                            ['journal_entry_id' => $je->id, 'account_code' => '2120', 'account_name' => 'PPN Keluaran (11%)', 'account_type' => 'Kewajiban', 'debit' => 0, 'credit' => $tax, 'created_at' => now(), 'updated_at' => now()],
                            ['journal_entry_id' => $je->id, 'account_code' => '5110', 'account_name' => 'Harga Pokok Penjualan (HPP)', 'account_type' => 'HPP', 'debit' => $totalCogs, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                            ['journal_entry_id' => $je->id, 'account_code' => '1145', 'account_name' => 'Persediaan Barang Jadi', 'account_type' => 'Aset', 'debit' => 0, 'credit' => $totalCogs, 'created_at' => now(), 'updated_at' => now()],
                        ]);

                        if ($paidAmt > 0 && $monthsBack <= 1) {
                            $targetAcc = $cust->channel === 'OEM' ? $bankMandiri : $bankBca;
                            CashTransaction::create([
                                'transaction_number' => $docNum->next('TRX', $invDate->format('Ym')),
                                'transaction_date' => $invDate->copy()->addDays(min(10, max(1, (int) now()->diffInDays($invDate))))->min(now())->toDateString(),
                                'bank_account_id' => $targetAcc->id,
                                'type' => 'Penerimaan',
                                'category' => 'Pelunasan Piutang',
                                'amount' => $paidAmt,
                                'reference_type' => 'Invoice',
                                'reference_id' => $inv->id,
                                'reference_number' => $inv->invoice_number,
                                'description' => "Pelunasan {$inv->invoice_number} dari {$cust->name}",
                                'created_by' => $users['Finance']->id,
                            ]);
                        }
                    }
                }
            }

            // Monthly Operational & Payroll Expenses (for realistic P&L Net Profit!)
            $expDate = $monthCarbon->copy()->setDay(min(25, (int) now()->day));
            $payrollAmt = 148500000;
            $utilityAmt = 46200000;
            $marketingAmt = 34000000;

            $jeExp = JournalEntry::create([
                'journal_number' => $docNum->next('JRN', $expDate->format('Ym')),
                'entry_date' => $expDate->toDateString(),
                'description' => 'Beban Gaji, Utilitas Pabrik & Pemasaran ' . $expDate->translatedFormat('F Y'),
                'reference_number' => 'OPS-' . $expDate->format('Ym'),
                'total_debit' => $payrollAmt + $utilityAmt + $marketingAmt,
                'total_credit' => $payrollAmt + $utilityAmt + $marketingAmt,
                'created_by' => $users['Finance']->id,
            ]);
            JournalLine::insert([
                ['journal_entry_id' => $jeExp->id, 'account_code' => '5210', 'account_name' => 'Beban Gaji & Tunjangan', 'account_type' => 'Beban', 'debit' => $payrollAmt, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                ['journal_entry_id' => $jeExp->id, 'account_code' => '5220', 'account_name' => 'Beban Listrik, Air & Utilitas Pabrik', 'account_type' => 'Beban', 'debit' => $utilityAmt, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                ['journal_entry_id' => $jeExp->id, 'account_code' => '5240', 'account_name' => 'Beban Promosi, Listing Fee & Marketplace', 'account_type' => 'Beban', 'debit' => $marketingAmt, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                ['journal_entry_id' => $jeExp->id, 'account_code' => '1112', 'account_name' => 'BCA KCU Pemuda Semarang', 'account_type' => 'Aset', 'debit' => 0, 'credit' => $payrollAmt + $utilityAmt + $marketingAmt, 'created_at' => now(), 'updated_at' => now()],
            ]);

            if ($monthsBack <= 1) {
                CashTransaction::create([
                    'transaction_number' => $docNum->next('TRX', $expDate->format('Ym')),
                    'transaction_date' => $expDate->toDateString(),
                    'bank_account_id' => $bankBca->id,
                    'type' => 'Pembayaran',
                    'category' => 'Gaji Karyawan',
                    'amount' => $payrollAmt,
                    'reference_number' => 'PAY-' . $expDate->format('Ym'),
                    'description' => 'Pembayaran payroll karyawan pabrik & kantor Semarang',
                    'created_by' => $users['Finance']->id,
                ]);
                CashTransaction::create([
                    'transaction_number' => $docNum->next('TRX', $expDate->format('Ym')),
                    'transaction_date' => $expDate->toDateString(),
                    'bank_account_id' => $kasKecil->id,
                    'type' => 'Pembayaran',
                    'category' => 'Biaya Operasional',
                    'amount' => 8450000,
                    'reference_number' => 'KK-' . $expDate->format('Ym'),
                    'description' => 'Biaya operasional & perawatan kebersihan area produksi',
                    'created_by' => $users['Finance']->id,
                ]);
            }
        }

        // 16. Sales Returns (3)
        $sampleInv = Invoice::first();
        SalesReturn::create([
            'return_number' => $docNum->next('RET'),
            'return_date' => now()->subDays(11)->toDateString(),
            'customer_id' => $customers['CUST-004']->id,
            'invoice_id' => $sampleInv?->id,
            'product_id' => $products['PAQ-BS-WV120']->id,
            'quantity' => 48,
            'refund_amount' => 456000,
            'reason' => 'Karton luar tertekan saat bongkar muat',
            'condition' => 'Layak Jual',
            'status' => 'Selesai',
        ]);
        SalesReturn::create([
            'return_number' => $docNum->next('RET'),
            'return_date' => now()->subDays(4)->toDateString(),
            'customer_id' => $customers['CUST-009']->id,
            'product_id' => $products['PAQ-PF-BL050']->id,
            'quantity' => 6,
            'refund_amount' => 408000,
            'reason' => 'Nozzle spray bocor saat pengiriman kurir',
            'condition' => 'Rusak/Reject',
            'status' => 'Disetujui',
        ]);

        // 17. HR Employees (12) & Attendances (3 days)
        $empDefs = [
            ['DG-001', 'Hendra Wijaya', 'Plant & Operations Manager', 'Manajemen', 'Tetap', 18500000],
            ['DG-002', 'Ratna Dewi', 'Head of ERP & Systems', 'Manajemen', 'Tetap', 13500000],
            ['DG-003', 'Siti Nurhaliza', 'Supervisor Produksi & QC', 'QC & R&D', 'Tetap', 9800000],
            ['DG-004', 'dr. Amelia Kusuma', 'Formulator R&D Personal Care', 'QC & R&D', 'Tetap', 11200000],
            ['DG-005', 'Bagus Pratama', 'Kepala Gudang & Logistik', 'Gudang & Logistik', 'Tetap', 8500000],
            ['DG-006', 'Arif Hidayat', 'Admin Stok FEFO & Ekspedisi', 'Gudang & Logistik', 'Tetap', 5400000],
            ['DG-007', 'Clarissa Putri', 'Key Account Manager Modern Trade & OEM', 'Sales & Marketing', 'Tetap', 12000000],
            ['DG-008', 'Dimas Prakoso', 'E-Commerce & Marketplace Specialist', 'Sales & Marketing', 'Tetap', 6800000],
            ['DG-009', 'Nadia Kusuma', 'Finance & Tax Supervisor', 'Keuangan & Admin', 'Tetap', 9500000],
            ['DG-010', 'Eko Wahyudi', 'Operator Mesin Stamping Sabun', 'Produksi', 'Tetap', 4800000],
            ['DG-011', 'Rina Wulandari', 'Operator Filling Lotion & Perfume', 'Produksi', 'Kontrak', 4400000],
            ['DG-012', 'Fajar Nugroho', 'Analis Lab QC Mikrobiologi', 'QC & R&D', 'Kontrak', 5600000],
        ];
        $emps = [];
        foreach ($empDefs as $i => [$code, $name, $pos, $dept, $st, $sal]) {
            $emps[] = Employee::create([
                'employee_code' => $code,
                'name' => $name,
                'position' => $pos,
                'department' => $dept,
                'employment_status' => $st,
                'phone' => '0812-2800-' . str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT),
                'email' => strtolower(str_replace([' ', '.'], ['', ''], explode(' ', $name)[0])) . '@dinacograsia.co.id',
                'join_date' => now()->subMonths(rand(6, 48))->toDateString(),
                'base_salary' => $sal,
                'is_active' => true,
            ]);
        }

        for ($d = 2; $d >= 0; $d--) {
            $aDate = now()->subDays($d)->toDateString();
            foreach ($emps as $idx => $emp) {
                if ($d === 0 && $idx >= 10) {
                    continue; // Leave 2 employees unchecked today so user can click "✓ Hadir" in demo!
                }
                $status = ($idx === 7 && $d === 0) ? 'Terlambat' : (($idx === 9 && $d === 0) ? 'Izin' : 'Hadir');
                Attendance::create([
                    'employee_id' => $emp->id,
                    'attendance_date' => $aDate,
                    'check_in' => $status === 'Izin' ? null : ($status === 'Terlambat' ? '08:27' : '07:54'),
                    'check_out' => $status === 'Izin' ? null : ($d === 0 ? null : '17:04'),
                    'status' => $status,
                    'notes' => $status === 'Izin' ? 'Izin keperluan keluarga' : null,
                ]);
            }
        }

        // 18. Seed Realistic Activity Logs
        $seedLogs = [
            [$users['Produksi']->id, 'Produksi', 'Work Order OEM', 'WO-OEM-01', 'Menjalankan produksi repeat order OEM Indomaret Bar Soap Rose Milk 4.000 pcs.'],
            [$users['Gudang']->id, 'Pembelian', 'Terima Barang (GRN)', 'GRN-2026', 'Menerima pengiriman Gliserin & Para-DCB dari PT Brataco Chemika Semarang.'],
            [$users['Sales']->id, 'Penjualan', 'Buat Sales Order', 'SO-MT-01', 'Mencatat pesanan Modern Trade PT Indomarco Prismatama (Indomaret) DC Semarang.'],
            [$users['Produksi']->id, 'Quality Control', 'Uji Mutu Batch', 'QC-SHU-01', 'Menahan sementara batch Shunton EDP Midnight Amber untuk uji stabilitas 24 jam.'],
            [$users['Finance']->id, 'Penjualan', 'Terima Pembayaran', 'INV-LUNAS', 'Mencatat pelunasan piutang dari PT Lion Super Indo ke rekening BCA KCU Pemuda.'],
            [$users['Admin']->id, 'Formula / BOM', 'Update HPP', 'BOM-PAQBSWV-V11', 'Mengaktifkan Formula v1.1 Paquito Bar Soap Wild Violet 120gr dengan HPP otomatis.'],
        ];
        foreach ($seedLogs as $idx => [$uid, $mod, $act, $ref, $desc]) {
            ActivityLog::create([
                'user_id' => $uid,
                'module' => $mod,
                'action' => $act,
                'reference_number' => $ref,
                'description' => $desc,
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subHours($idx * 3 + 1),
                'updated_at' => now()->subHours($idx * 3 + 1),
            ]);
        }

        // 19. Run Cross-Module Automation (flips overdue invoices & creates real notifications!)
        app(AutomationService::class)->runAll();
    }
}
