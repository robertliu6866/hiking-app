<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripOrder;
use App\Models\TripWish;
use App\Services\RegistrationRoster;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(['wish', 'trip'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $type = $filters['type'] ?? 'wish';
        $query = $type === 'wish'
            ? TripWish::query()->with('user')->withCount(['users as joined_count', 'registrations'])
            : Trip::query()->with('user')->withCount(['participants as joined_count', 'registrations',
                'reservedOrders as pending_count' => fn ($query) => $query
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->whereNotExists(fn ($newer) => $newer->selectRaw('1')->from('trip_orders as newer_orders')
                        ->whereColumn('newer_orders.trip_id', 'trip_orders.trip_id')
                        ->whereColumn('newer_orders.user_id', 'trip_orders.user_id')
                        ->whereColumn('newer_orders.id', '>', 'trip_orders.id')),
            ]);
        if ($term = trim($filters['q'] ?? '')) {
            $column = $type === 'wish' ? 'mountain' : 'title';
            $query->whereRaw($column." LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%']);
        }
        $activities = $query->orderByDesc($type === 'wish' ? 'wished_date' : 'departure_time')->orderByDesc('id')->paginate(12)->withQueryString();

        return response()->view('admin.registrations.index', compact('activities', 'type', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $type, int $id, RegistrationRoster $roster)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(RegistrationRoster::LABELS))],
            'completion' => ['nullable', Rule::in(['complete', 'missing'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $activity = $roster->activity($type, $id);
        $rows = $roster->rows($activity);
        $active = $rows->whereIn('status', ['joined', 'pending']);
        $stats = [
            'joined' => $rows->where('status', 'joined')->count(),
            'pending' => $rows->where('status', 'pending')->count(),
            'complete' => $active->where('complete', true)->count(),
            'missing' => $active->where('complete', false)->count(),
        ];
        $rows = $rows->filter(function ($row) use ($filters) {
            $term = trim($filters['q'] ?? '');

            return (empty($filters['status']) || $row['status'] === $filters['status'])
                && (empty($filters['completion']) || $row['complete'] === ($filters['completion'] === 'complete'))
                && ($term === '' || mb_stripos($row['user']->name.' '.$row['user']->email.' '.$row['user']->phone, $term) !== false);
        });

        return response()->view('admin.registrations.show', [
            'activity' => $activity, 'type' => $type, 'title' => $roster->title($activity),
            'rows' => $rows, 'stats' => $stats, 'filters' => $filters,
            'labels' => RegistrationRoster::LABELS,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function export(string $type, int $id, RegistrationRoster $roster)
    {
        $activity = $roster->activity($type, $id);
        $rows = $roster->rows($activity);

        return response()->streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['姓名', 'Email', '電話', '手機', '生日', '國籍', '證件號碼（遮罩）', '地址', '年齡', '性別', '登山經驗', '緊急聯絡人', '緊急聯絡電話', '報名狀態', '資料狀態', '飲食需求', '健康備註', '特殊需求', '備註', '付款狀態', '付款金額'], ',', '"', '');
            foreach ($rows as $row) {
                $user = $row['user'];
                $form = $row['registration'];
                $values = [$user->name, $user->email, $user->telephone, $user->phone, $user->birth_date?->format('Y-m-d'), $user->nationality, $user->masked_identity_number, $user->address, $user->birth_date?->age ?? $user->age, $user->gender, $user->hiking_experience,
                    $user->emergency_contact_name, $user->emergency_contact_phone, $row['status_label'],
                    $row['complete'] ? '資料齊全' : implode('、', $row['missing']),
                    $form?->dietary_restrictions, $form?->health_notes, $form?->special_requests, $form?->notes,
                    match ($row['order']?->status) {
                        TripOrder::STATUS_PAID => '已付款',
                        TripOrder::STATUS_FAILED => '付款失敗',
                        TripOrder::STATUS_CANCELED => '已取消',
                        null => '無訂單',
                        default => '尚未付款',
                    }, $row['order']?->amount];
                // Neutralize spreadsheet formulas in user-controlled cells.
                $values = array_map(fn ($value) => preg_match('/^[\s\x00-\x1f]*[=+@-]/u', (string) $value) ? "'".$value : ($value ?? ''), $values);
                fputcsv($stream, $values, ',', '"', '');
            }
            fclose($stream);
        }, 'registration-'.$type.'-'.$id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
