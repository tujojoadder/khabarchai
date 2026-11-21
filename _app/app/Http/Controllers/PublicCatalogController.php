<?php

namespace App\Http\Controllers;

use App\Support\Seo;

class PublicCatalogController extends Controller
{
    public function home()
    {
        if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
            return redirect()->route('user.home')->header('Cache-Control', 'private, no-store');
        }
        return view('public.home', ['seo' => [
            'title' => 'খাবার চাই — Food Surplus Marketplace in Bangladesh | KhabarChai',
            'description' => Seo::description(null),
            'canonical' => Seo::route('public.home'),
        ]]);
    }

    public function sitemap()
    {
        $url = htmlspecialchars(Seo::route('public.home'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .'<url><loc>'.$url.'</loc></url></urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
