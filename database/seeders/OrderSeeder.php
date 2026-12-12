<?php
 
namespace Database\Seeders;
 
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
 
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::count() > 0) {
            return;
        }
 
        mt_srand(2026);
 
        $customers = User::where('role', 'customer')->get();
        $variants = ProductVariant::with('product')
            ->whereHas('product', fn ($q) => $q->where('status', 'live'))
            ->get();
 
        $statuses = array_merge(
            array_fill(0, 24, 'delivered'),
            ['shipped', 'shipped', 'packed', 'qc', 'paid', 'cancelled', 'cancelled', 'returned']
        );
 
        $methods = ['qris', 'va', 'cod'];
 
        foreach ($statuses as $status) {
            $user = $customers[mt_rand(0, $customers->count() - 1)];
            $method = $methods[mt_rand(0, 2)];
            $daysAgo = $status === 'delivered' ? mt_rand(8, 170) : mt_rand(0, 7);
            $created = now()->subDays($daysAgo)->setTime(mt_rand(8, 21), mt_rand(0, 59));
 
            $lines = [];
            for ($i = 0, $n = mt_rand(1, 3); $i < $n; $i++) {
                $variant = $variants[mt_rand(0, $variants->count() - 1)];
                $lines[$variant->id] = ['variant' => $variant, 'qty' => mt_rand(1, 2)];
            }
 
            $subtotal = collect($lines)->sum(fn ($l) => $l['variant']->product->final_price * $l['qty']);
            $shippingFee = $subtotal >= 1500000 ? 0 : 20000;
            $total = $subtotal + $shippingFee + 5000;
 
            $address = $user->addresses()->first();
            $tracked = in_array($status, ['shipped', 'delivered', 'returned'], true);
 
            $order = Order::create([
                'order_number' => Order::generateNumber(),
                'user_id' => $user->id,
                'recipient_name' => $address->recipient_name ?? $user->name,
                'recipient_phone' => $address->phone ?? $user->phone,
                'shipping_address' => $address->address_line ?? 'Alamat contoh No. ' . mt_rand(1, 99),
                'shipping_city' => $address->city ?? $user->city,
                'shipping_courier' => 'J&T',
                'shipping_service' => 'Reguler',
                'shipping_fee' => $shippingFee,
                'insurance_fee' => 5000,
                'subtotal' => $subtotal,
                'total' => $total,
                'payment_method' => $method,
                'payment_channel' => $method === 'va' ? 'BCA' : null,
                'status' => $status,
                'tracking_number' => $tracked ? 'JNT' . mt_rand(10000000, 99999999) : null,
                'paid_at' => ($status !== 'cancelled' && $method !== 'cod') ? $created : null,
                'delivered_at' => $status === 'delivered' ? $created->copy()->addDays(3) : null,
                'cancelled_at' => $status === 'cancelled' ? $created : null,
                'cancel_reason' => $status === 'cancelled' ? 'Data contoh' : null,
                'created_at' => $created,
                'updated_at' => $created,
            ]);
 
            foreach ($lines as $line) {
                $variant = $line['variant'];
 
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_variant_id' => $variant->id,
                    'product_id' => $variant->product_id,
                    'product_name' => $variant->product->name,
                    'sku' => $variant->sku,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'price' => $variant->product->final_price,
                    'quantity' => $line['qty'],
                    'subtotal' => $variant->product->final_price * $line['qty'],
                ]);
            }
 
            Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'channel' => $order->payment_channel,
                'reference' => 'SEED-' . $order->order_number,
                'amount' => $total,
                'status' => $status === 'cancelled' ? 'failed' : (($method === 'cod' && $status !== 'delivered') ? 'pending' : 'paid'),
                'paid_at' => $order->paid_at,
            ]);
 
            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => $status,
                'note' => 'Data contoh',
                'created_at' => $created,
                'updated_at' => $created,
            ]);
        }
    }
}
