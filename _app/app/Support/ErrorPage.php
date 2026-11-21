<?php
namespace App\Support;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class ErrorPage
{
    public static function context(Request $request, int $status): array
    {
        $base = rtrim((string) config('app.url'), '/');
        $role = $request->is('admin', 'admin/*', 'account/admin/*') ? 'admin'
            : ($request->is('restaurant', 'restaurant/*', 'account/restaurant/*') ? 'restaurant' : 'user');
        $authenticated = false;
        try {
            if (! $request->is('user', 'user/*', 'account/*', 'admin', 'admin/*', 'restaurant', 'restaurant/*')) {
                foreach (['admin', 'restaurant', 'user'] as $candidate) {
                    if (Auth::guard($candidate === 'user' ? 'web' : $candidate)->check()) { $role = $candidate; break; }
                }
            }
            $authenticated = Auth::guard($role === 'user' ? 'web' : $role)->check();
        } catch (\Throwable) {
            // Error pages must still render when the database/session backend is unavailable.
        }
        $home = ['user'=>'/user', 'restaurant'=>'/restaurant/dashboard', 'admin'=>'/admin/dashboard'][$role];
        $links = [
            'user'=>[['হোম','/user'],['অর্ডার','/user/orders'],['প্রোফাইল','/user/profile']],
            'restaurant'=>[['ড্যাশবোর্ড','/restaurant/dashboard'],['লিস্টিং','/restaurant/food-listings'],['অর্ডার','/restaurant/orders']],
            'admin'=>[['ড্যাশবোর্ড','/admin/dashboard'],['রিপোর্ট','/admin/reports'],['সাপোর্ট','/admin/support']],
        ];
        if ($role === 'admin' && $authenticated) {
            try {
                $admin = Auth::guard('admin')->user();
                if (! $admin->is_active) { $authenticated = false; $home = '/'; $links['admin'] = [['মূল পাতা','/']]; }
                else {
                    $home = $admin->is_super_admin ? '/admin/dashboard' : '/admin/workspace';
                    $candidates = [['আমার কাজ','/admin/workspace','admin.workspace'],['ড্যাশবোর্ড','/admin/dashboard','admin.dashboard'],['রেস্টুরেন্ট','/admin/restaurants','admin.restaurants'],['সাপোর্ট','/admin/support','admin.support']];
                    $links['admin'] = array_map(fn($x)=>[$x[0],$x[1]],array_values(array_filter($candidates,fn($x)=>AdminAccess::allowsRoute($admin,$x[2]))));
                }
            } catch (\Throwable) { $authenticated = false; }
        }
        $pages = [
            400=>['অনুরোধটি সঠিক নয়','লিংক বা দেওয়া তথ্যটি ঠিক নেই। সঠিক পেজ থেকে আবার চেষ্টা করুন।','request','M12 8v4m0 4h.01M10 3 2 18h20L14 3a2 2 0 0 0-4 0Z'],
            401=>['লগইন করা প্রয়োজন','এই পেজটি দেখতে আপনার অ্যাকাউন্টে প্রবেশ করুন। সেশনের মেয়াদ শেষ হয়ে থাকলে আবার লগইন করুন।','session','M7 10V7a5 5 0 0 1 10 0v3M5 10h14v11H5zM12 14v3'],
            403=>['এই পেজে প্রবেশের অনুমতি নেই','এই কাজটি করার অনুমতি আপনার অ্যাকাউন্টে নেই। নিজের প্যানেল থেকে প্রয়োজনীয় পেজটি খুলুন।','forbidden','M7 10V7a5 5 0 0 1 10 0v3M5 10h14v11H5zM12 14v3'],
            404=>['পেজটি খুঁজে পাওয়া যায়নি','লিংকটি ভুল হতে পারে অথবা পেজটি সরিয়ে নেওয়া হয়েছে। এখান থেকেই আবার শুরু করুন।','missing','M21 21l-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0ZM7 10h6'],
            405=>['এইভাবে অনুরোধটি করা যাবে না','পেজের নির্ধারিত বাটন বা ফর্ম ব্যবহার করে আবার চেষ্টা করুন।','request','M4 7h16M16 3l4 4-4 4M20 17H4m4-4-4 4 4 4'],
            408=>['অনুরোধের সময় শেষ হয়েছে','সংযোগ ধীর হওয়ায় অনুরোধটি শেষ করা যায়নি। সংযোগ ঠিক হলে আবার চেষ্টা করুন।','timeout','M12 8v5l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z'],
            410=>['পেজটি আর পাওয়া যাচ্ছে না','এই পুরোনো লিংকটি এখন বন্ধ। মূল পেজে ফিরে নতুন তথ্য দেখুন।','missing','M4 4l16 16M9 3h6v5l4 8v5H5v-5l4-8Z'],
            413=>['ফাইল বা অনুরোধটি বেশি বড়','ছোট আকারের ফাইল দিন এবং ফর্মে দেখানো আপলোডের সীমা মেনে আবার চেষ্টা করুন।','upload','M12 16V3m-5 5 5-5 5 5M4 15v6h16v-6'],
            419=>['আপনার সেশনের মেয়াদ শেষ হয়েছে','নিরাপত্তার জন্য পুরোনো ফর্মটি গ্রহণ করা হয়নি। পেজটি নতুন করে খুলুন অথবা আবার লগইন করুন।','session','M12 8v5l-3 2M3 11a9 9 0 1 1 2 7M3 4v7h7'],
            422=>['দেওয়া তথ্যগুলো আবার দেখুন','এক বা একাধিক তথ্য সঠিক নয়। ফর্মে ফিরে তথ্য ঠিক করে আবার পাঠান।','request','M9 5h11M9 12h11M9 19h11M3 5h.01M3 12h.01M3 19h.01'],
            429=>['একটু বিরতি নিন','অল্প সময়ে অনেক অনুরোধ এসেছে। কিছুক্ষণ অপেক্ষা করে আবার চেষ্টা করুন।','limit','M8 4v16M16 4v16M3 3h18v18H3z'],
            500=>['কিছু একটা সমস্যা হয়েছে','আমাদের সার্ভারে কাজটি শেষ করা যায়নি। একটু পরে আবার চেষ্টা করুন। পেমেন্ট হয়ে থাকলে আবার টাকা না দিয়ে অর্ডারের অবস্থা দেখুন।','server','M13 2 3 14h8l-1 8 11-13h-8l1-7Z'],
            502=>['সেবার সঙ্গে সংযোগ পাওয়া যাচ্ছে না','প্রয়োজনীয় সেবা এখন উত্তর দিচ্ছে না। কিছুক্ষণ পরে আবার পেজটি খুলুন।','connection','M8 5H3v14h5m8-14h5v14h-5M7 12h10m-6-4 4 4-4 4'],
            503=>['সেবাটি সাময়িকভাবে বন্ধ','রক্ষণাবেক্ষণ বা সাময়িক সমস্যার কারণে এখন কাজ করা যাচ্ছে না। কিছুক্ষণ পরে ফিরে আসুন।','maintenance','M14 6a4 4 0 0 0-5 5L3 17l4 4 6-6a4 4 0 0 0 5-5l-3 3-4-4 3-3Z'],
            504=>['সেবাটি উত্তর দিতে দেরি করছে','সংযোগের সময় শেষ হয়ে গেছে। পেমেন্ট পাঠিয়ে থাকলে অর্ডার দেখে নিশ্চিত হয়ে তারপর আবার চেষ্টা করুন।','timeout','M12 8v4l3 3M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z'],
        ];
        [$title,$message,$kind,$icon] = $pages[$status] ?? ($status >= 500 ? $pages[500] : $pages[400]);
        return compact('base','role','authenticated','title','message','kind','icon','status') + [
            'home'=>$base.($authenticated ? (is_array($home) ? $home[$role] : $home) : '/'), 'login'=>$base.'/'.$role.'/login',
            'label'=>['user'=>'কাস্টমার','restaurant'=>'রেস্টুরেন্ট','admin'=>'অ্যাডমিন'][$role],
            'links'=>$authenticated ? array_map(fn($link)=>[$link[0],$base.$link[1]],$links[$role]) : [['মূল পাতা',$base.'/']],
        ];
    }
}
