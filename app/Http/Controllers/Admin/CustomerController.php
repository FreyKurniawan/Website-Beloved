<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
 
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'in:1,2,3'],
        ]);
 
        $revenue = ReportController::REVENUE_STATUSES;
 
        $query = User::where('role', 'customer')
            ->withCount(['orders as orders_count' => fn ($q) => $q->whereIn('status', $revenue)])
            ->withSum(['orders as spent' => fn ($q) => $q->whereIn('status', $revenue)], 'total');
 
        if (! empty($filters['tier'])) {
            $query->where('tier', $filters['tier']);
        }
 
        if (! empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
 
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('email', 'like', $term)
                  ->orWhere('city', 'like', $term)
                  ->orWhere('member_code', 'like', $term);
            });
        }
 
        $buyers = Order::whereIn('status', $revenue)->distinct()->count('user_id');
        $sum = (int) Order::whereIn('status', $revenue)->sum('total');
 
        return view('admin.customers.index', [
            'customers' => $query->orderBy('name')->paginate(8)->withQueryString(),
            'filters' => $filters,
            'total' => User::where('role', 'customer')->count(),
            'tier2' => User::where('role', 'customer')->where('tier', 2)->count(),
            'tier3' => User::where('role', 'customer')->where('tier', 3)->count(),
            'average' => $buyers > 0 ? intdiv($sum, $buyers) : 0,
        ]);
    }
 
    public function show(User $user): View
    {
        abort_unless($user->role === 'customer', 404);
 
        $user->load('addresses');
 
        return view('admin.customers.show', [
            'customer' => $user,
            'orders' => $user->orders()->with('items')->latest()->limit(10)->get(),
        ]);
    }
 
    public function updateTier(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'customer', 404);
 
        $data = $request->validate(['tier' => ['required', 'in:1,2,3']]);
        $user->update(['tier' => $data['tier']]);
 
        return back()->with('status', 'Tier ' . $user->name . ' diubah menjadi ' . $user->fresh()->tier_label . '.');
    }
}
