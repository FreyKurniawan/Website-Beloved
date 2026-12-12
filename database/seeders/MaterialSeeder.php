<?php
 
namespace Database\Seeders;
 
use App\Models\Material;
use App\Models\MaterialTrend;
use Illuminate\Database\Seeder;
 
class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        if (Material::count() > 0) {
            return;
        }
 
        $materials = [
            // nama, spesifikasi, kebutuhan (meter), prioritas, catatan, restock (hari), saran, volume awal, volume akhir
            ['Katun Tebal 280-450 GSM', 'Ring-spun combed, solid', 4800, 'tinggi', null, 14, 'Tambah pesanan ke vendor 25%', 2900, 4280],
            ['Linen Murni', 'Flax yarn, 180 GSM', 2100, 'sedang', null, 21, 'Pertahankan stok saat ini', 1500, 2040],
            ['Ripstop Twill', 'Water-repellent, 210 GSM poly-cotton', 1500, 'naik', '+40%', 30, 'Pesan bahan lebih awal', 700, 875],
        ];
 
        foreach ($materials as [$name, $spec, $demand, $priority, $note, $days, $advice, $from, $to]) {
            $material = Material::create([
                'name' => $name, 'spec' => $spec, 'demand_meters' => $demand,
                'priority' => $priority, 'priority_note' => $note,
                'restock_days' => $days, 'advice' => $advice,
            ]);
 
            for ($i = 0; $i < 12; $i++) {
                MaterialTrend::create([
                    'material_id' => $material->id,
                    'month' => now()->startOfMonth()->subMonths(11 - $i)->toDateString(),
                    'volume' => (int) round($from + ($to - $from) * ($i / 11)),
                ]);
            }
        }
    }
}
