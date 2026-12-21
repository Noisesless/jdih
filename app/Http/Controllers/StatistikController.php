<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CommunitySatisfaction;
use App\Models\LegalDecision;
use App\Models\LegalDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class StatistikController extends Controller
{
    public function index(Request $request): Response
    {
        $userAgent = $request->header('User-Agent', '');
        $isMobile = preg_match('/Mobile|Android|BlackBerry|iPhone|iPad|iPod|Opera Mini|IEMobile|WPDesktop/i', $userAgent)
            || $request->query('mode') === 'mobile';

        $payload = $this->getPayload();

        if ($isMobile) {
            return Inertia::render('Mobile/Statistik', $payload);
        }

        return Inertia::render('Statistik', $payload);
    }

    public function mobile(): Response
    {
        return Inertia::render('Mobile/Statistik', $this->getPayload());
    }

    private function getPayload(): array
    {
        $categories = Category::withCount('legalDocuments')->get();

        $dataJenis = $categories->map(fn ($cat) => [
            'name'   => $cat->name,
            'short'  => $cat->code ?? $cat->name,
            'jumlah' => (int) $cat->legal_documents_count,
            'href'   => "/{$cat->slug}",
            'color'  => '#0d9488',
        ]);

        // Putusan disimpan di tabel terpisah (legal_decisions), tambahkan manual
        $putusanCount = LegalDecision::count();
        if ($putusanCount > 0) {
            $dataJenis->push([
                'name'   => 'Putusan Pengadilan',
                'short'  => 'PUT',
                'jumlah' => $putusanCount,
                'href'   => '/putusan',
                'color'  => '#0d9488',
            ]);
        }

        $dataTahun = LegalDocument::selectRaw('year, count(*) as jumlah')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->limit(11)
            ->get()
            ->reverse()
            ->map(fn ($d) => [
                'year'   => (string) $d->year,
                'tahun'  => (string) $d->year,
                'jumlah' => (int) $d->jumlah,
            ])
            ->values();

        $dataPie = $dataJenis->sortByDesc('jumlah')->take(4)->values();
        $othersCount = $dataJenis->sortByDesc('jumlah')->slice(4)->sum('jumlah');

        if ($othersCount > 0) {
            $dataPie->push([
                'name'  => 'Lainnya',
                'value' => $othersCount,
                'color' => '#94a3b8',
            ]);
        }

        $ikm = CommunitySatisfaction::all();
        $ikmScore = 0;
        if ($ikm->count() > 0) {
            $totalIkm = 0;
            $countIkm = 0;
            foreach ($ikm as $r) {
                foreach (['u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7', 'u8', 'u9'] as $u) {
                    if ($r->$u) {
                        $totalIkm += $r->$u;
                        $countIkm++;
                    }
                }
            }
            $ikmScore = $countIkm > 0 ? round(($totalIkm / $countIkm) * 25, 2) : 0;
        }

        $processedDataJenis = $dataJenis->sortByDesc('jumlah')->values();
        $processedDataPie = $dataPie->map(fn ($item) => [
            'name'  => $item['name'],
            'value' => $item['jumlah'] ?? $item['value'],
            'color' => $item['color'] ?? '#0d9488',
        ])->values();
        $totalCount = $dataJenis->sum('jumlah');

        // Statistik Status Keberlakuan PUU
        $statusCounts = LegalDocument::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusStats = [
            'berlaku'       => (int) $statusCounts->get('Berlaku', 0),
            'tidak_berlaku' => (int) $statusCounts->get('Tidak Berlaku', 0),
            'dicabut'       => (int) $statusCounts->get('Dicabut', 0),
        ];

        // Statistik Pengunjung & Pembaca Portal
        $visitorStats = Cache::remember('portal.visitor_stats', 60, function () {
            $today = now()->toDateString();
            $startOfMonth = now()->startOfMonth()->toDateString();
            $hasVisitorTable = Schema::hasTable('visitors');

            $todayVisitors = $hasVisitorTable
                ? DB::table('visitors')->where('visited_date', $today)->count()
                : 0;

            $todayHits = $hasVisitorTable
                ? (int) (DB::table('visitors')->where('visited_date', $today)->sum('hits') ?: 0)
                : 0;

            $monthVisitors = $hasVisitorTable
                ? DB::table('visitors')->where('visited_date', '>=', $startOfMonth)->count()
                : 0;

            $totalTrackedHits = $hasVisitorTable
                ? (int) (DB::table('visitors')->sum('hits') ?: 0)
                : 0;

            $totalDocViews = (int) LegalDocument::sum('view_count');
            $baseVisitors = 128450;
            $totalVisitors = $baseVisitors + $totalTrackedHits;

            // Indikator pengguna online aktif (window 5 menit)
            $activeOnline = Cache::get('active_online_visitors', []);
            $now = time();
            if (is_array($activeOnline)) {
                $activeOnline = array_filter($activeOnline, fn ($t) => ($now - $t) < 300);
                $onlineCount = max(1, count($activeOnline));
            } else {
                $onlineCount = 1;
            }

            return [
                'today'      => max(1, $todayVisitors),
                'today_hits' => max(1, $todayHits),
                'month'      => max(1, $monthVisitors),
                'total'      => $totalVisitors,
                'doc_views'  => $totalDocViews,
                'online'     => $onlineCount,
            ];
        });

        return [
            'dataJenis'    => $processedDataJenis,
            'dataTahun'    => $dataTahun,
            'dataPie'      => $processedDataPie,
            'total'        => $totalCount,
            'ikmScore'     => $ikmScore,
            'statusStats'  => $statusStats,
            'visitorStats' => $visitorStats,
        ];
    }
}
