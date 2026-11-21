<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\FinancialReportService;
use Illuminate\Http\Request;
class ReportController extends Controller
{
    public function index(Request $request, FinancialReportService $reports)
    {
        $data = $request->validate(['from' => ['nullable','date_format:Y-m-d'], 'to' => ['nullable','date_format:Y-m-d'], 'download' => ['nullable','in:csv']]);
        $from = $data['from'] ?? today()->startOfMonth()->toDateString();
        $to = $data['to'] ?? today()->toDateString();
        if ($from > $to || \Carbon\Carbon::parse($from)->diffInDays($to) > 366) {
            throw \Illuminate\Validation\ValidationException::withMessages(['from' => 'শুরু ও শেষের তারিখ সঠিক দিন; একবারে সর্বোচ্চ ৩৬৬ দিনের রিপোর্ট দেখুন।']);
        }
        $metrics = $reports->period($from, $to);
        if (($data['download'] ?? '') === 'csv') {
            return response()->streamDownload(function () use ($metrics, $reports, $from, $to) {
                $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
                fputcsv($f, ['পিকআপ তারিখ', $from, $to]); fputcsv($f, ['বিষয়', 'BDT / সংখ্যা']);
                foreach ($metrics as $label => $value) fputcsv($f, [$label, $value]);
                fputcsv($f, []); fputcsv($f, ['তারিখ', 'পরিশোধিত অর্ডার', 'সংগৃহীত খাবারের মূল্য', 'কমিশন', 'দোকানে নগদ', 'নিষ্পত্তিকৃত অগ্রিম']);
                foreach ($reports->daily($from, $to)->cursor() as $day) fputcsv($f, (array) $day);
                fclose($f);
            }, 'financial-summary-'.$from.'-'.$to.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
        }
        return view('admin.reports', ['metrics'=>$metrics,'from'=>$from,'to'=>$to,'balances'=>$reports->metrics(),
            'daily'=>$reports->daily($from,$to)->paginate(15,['*'],'days_page')->withQueryString(),
            'restaurants'=>$reports->restaurants($from,$to)->paginate(15,['*'],'shops_page')->withQueryString()]);
    }
}
