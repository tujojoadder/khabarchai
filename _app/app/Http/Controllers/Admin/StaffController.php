<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\AdminAccess;
use App\Support\PasswordBytes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function workspace(Request $request)
    {
        $modules = [];
        $routes = ['dashboard' => 'admin.dashboard', 'restaurants' => 'admin.restaurants', 'support' => 'admin.support', 'customers' => 'admin.customers', 'food-listings' => 'admin.food-listings', 'orders' => 'admin.orders', 'payouts' => 'admin.payouts', 'reports' => 'admin.reports', 'settings' => 'admin.settings'];
        foreach (AdminAccess::GROUPS as $key => $group) {
            if ($request->user('admin')->canAccess($key.'.view')) {
                $modules[] = ['label' => $group['label'], 'route' => $routes[$key]];
            }
        }

        return view('admin.staff.workspace', compact('modules'));
    }

    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $q = trim($data['q'] ?? '');
        $staff = Admin::where('is_super_admin', false)->when($q, fn ($query) => $query->where(function ($query) use ($q) {
            $like = '%'.addcslashes($q, '_%\\').'%';
            $query->where('name', 'like', $like)->orWhere('email', 'like', $like);
        }))->latest('id')->paginate(15)->withQueryString();

        return view('admin.staff.index', compact('staff', 'q'));
    }

    public function create()
    {
        return view('admin.staff.form', ['staff' => (new Admin)->forceFill(['is_active' => true]), 'groups' => AdminAccess::GROUPS]);
    }

    public function edit(Admin $staff)
    {
        abort_if($staff->is_super_admin, 403);

        return view('admin.staff.form', ['staff' => $staff, 'groups' => AdminAccess::GROUPS]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $staff = new Admin;
        $staff->fill(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'user_name' => 'staff-'.Str::lower(Str::random(20))]);
        $staff->forceFill(['is_super_admin' => false, 'is_active' => $data['is_active'], 'permissions' => AdminAccess::normalize($data['permissions'])])->save();
        $this->audit('created', $staff, $request);

        return redirect()->route('admin.staff.index')->with('success', 'স্টাফ account তৈরি হয়েছে। নির্ধারিত অনুমতি দিয়েই তিনি login করতে পারবেন।');
    }

    public function update(Request $request, Admin $staff)
    {
        abort_if($staff->is_super_admin, 403);
        $data = $this->validated($request, $staff);
        $staff = DB::transaction(function () use ($staff, $data) {
            $locked = Admin::lockForUpdate()->findOrFail($staff->id);
            abort_if($locked->is_super_admin, 403);
            $locked->fill(['name' => $data['name'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $locked->password = $data['password'];
            }
            $locked->forceFill(['is_active' => $data['is_active'], 'permissions' => AdminAccess::normalize($data['permissions']), 'remember_token' => Str::random(60)])->save();

            return $locked;
        }, 3);
        $this->audit('updated', $staff, $request);

        return redirect()->route('admin.staff.index')->with('success', 'স্টাফের তথ্য ও অনুমতি আপডেট হয়েছে। পরবর্তী request থেকেই নতুন অনুমতি কার্যকর হবে।');
    }

    public function destroy(Request $request, Admin $staff)
    {
        DB::transaction(function () use ($staff) {
            $locked = Admin::lockForUpdate()->findOrFail($staff->id);
            abort_if($locked->is_super_admin, 403);
            $locked->forceFill(['is_active' => false, 'remember_token' => Str::random(60)])->save();
            $locked->delete();
        }, 3);
        $this->audit('removed', $staff, $request);

        return redirect()->route('admin.staff.index')->with('success', 'স্টাফ account সরানো হয়েছে।');
    }

    private function validated(Request $request, ?Admin $staff = null): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        return $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'string', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($staff?->id)], 'password' => [$staff ? 'nullable' : 'required', 'string', 'min:12', 'max:72', new PasswordBytes, 'confirmed'], 'is_active' => ['required', 'boolean'], 'permissions' => ['required', 'array', 'min:1', 'max:'.count(AdminAccess::keys())], 'permissions.*' => ['required', 'string', 'distinct', Rule::in(AdminAccess::keys())], 'is_super_admin' => ['prohibited'], 'remember_token' => ['prohibited']]);
    }

    private function audit(string $action, Admin $staff, Request $request): void
    {
        Log::info('Admin staff '.$action, ['actor_id' => $request->user('admin')->id, 'staff_id' => $staff->id, 'active' => $staff->is_active, 'permissions' => $staff->permissions]);
    }
}
