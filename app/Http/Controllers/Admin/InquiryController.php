<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $selectedForm = $request->query('form');
        $showFormsList = !$request->hasAny(['form', 'status', 'search', 'page', 'per_page']);

        $allInquiries = Inquiry::withoutTrashed()->get(['id', 'service', 'status', 'created_at']);
        $forms = $allInquiries
            ->groupBy(fn ($item) => filled($item->service) ? trim($item->service) : 'General Contact Form')
            ->map(function ($items, $formName) {
                return [
                    'name' => $formName,
                    'total' => $items->count(),
                    'new_count' => $items->where('status', 'new')->count(),
                    'latest_at' => $items->max('created_at'),
                ];
            })
            ->keyBy('name');
        foreach (\App\Http\Controllers\CleanJeanController::FORMS as $name) {
            if (!$forms->has($name)) {
                $forms->put($name, ['name' => $name, 'total' => 0, 'new_count' => 0, 'latest_at' => null]);
            }
        }
        $forms = $forms->sortByDesc('latest_at')->values();

        $baseQuery = Inquiry::query();
        if (filled($selectedForm) && $selectedForm !== 'all') {
            if ($selectedForm === 'General Contact Form') {
                $baseQuery->where(function ($q) {
                    $q->whereNull('service')->orWhere('service', '');
                });
            } else {
                $baseQuery->where('service', $selectedForm);
            }
        }

        $counts = [
            'all' => (clone $baseQuery)->withoutTrashed()->count(),
            'new' => (clone $baseQuery)->withoutTrashed()->where('status', 'new')->count(),
            'in_progress' => (clone $baseQuery)->withoutTrashed()->where('status', 'in_progress')->count(),
            'contacted' => (clone $baseQuery)->withoutTrashed()->where('status', 'contacted')->count(),
            'closed' => (clone $baseQuery)->withoutTrashed()->where('status', 'closed')->count(),
            'trash' => (clone $baseQuery)->onlyTrashed()->count(),
        ];

        $query = clone $baseQuery;

        if ($status === 'trash') {
            $query->onlyTrashed()->latest();
        } elseif ($status !== 'all' && in_array($status, ['new', 'in_progress', 'contacted', 'closed'])) {
            $query->withoutTrashed()->where('status', $status)->latest();
        } else {
            $query->withoutTrashed()->latest();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, 'inquiries', 15, 1, 200);
        $inquiries = $query->paginate($perPage)->withQueryString();

        return view('admin.inquiries.index', compact('inquiries', 'counts', 'status', 'forms', 'selectedForm', 'showFormsList', 'perPage'));
    }

    public function show(Inquiry $inquiry)
    {
        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function markAllRead()
    {
        Inquiry::where('status', 'new')->update(['status' => 'in_progress']);
        return back()->with('success', 'All notifications marked as read.');
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $validated = $request->validate([
            'status' => 'required|in:new,in_progress,contacted,closed',
            'admin_notes' => 'nullable|string',
        ]);

        $inquiry->update($validated);
        return back()->with('success', 'Inquiry status updated successfully.');
    }

    public function destroy(Inquiry $inquiry)
    {
        $inquiry->delete(); // Soft delete
        return back()->with('success', 'Inquiry moved to Trash.');
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:trash,restore,force_delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = $validated['ids'];
        if ($validated['action'] === 'trash') {
            $count = Inquiry::whereIn('id', $ids)->delete();
            return back()->with('success', "{$count} lead(s) moved to Trash.");
        }

        if ($validated['action'] === 'restore') {
            $count = Inquiry::onlyTrashed()->whereIn('id', $ids)->restore();
            return back()->with('success', "{$count} lead(s) restored successfully.");
        }

        $count = Inquiry::onlyTrashed()->whereIn('id', $ids)->forceDelete();
        return back()->with('success', "{$count} lead(s) permanently deleted.");
    }

    public function restore($id)
    {
        $inquiry = Inquiry::onlyTrashed()->findOrFail($id);
        $inquiry->restore();
        return back()->with('success', 'Inquiry restored successfully.');
    }

    public function forceDelete($id)
    {
        $inquiry = Inquiry::onlyTrashed()->findOrFail($id);
        $inquiry->forceDelete(); // Permanently remove from database
        return back()->with('success', 'Inquiry permanently removed from database.');
    }

    public function emptyTrash()
    {
        $trashed = Inquiry::onlyTrashed()->get();
        foreach ($trashed as $inquiry) {
            $inquiry->forceDelete();
        }
        return back()->with('success', 'Inquiries trash emptied successfully.');
    }

    public function exportCsv(Request $request)
    {
        $filters = $request->validate([
            'forms' => ['nullable', 'array', 'max:50'],
            'forms.*' => ['string', 'max:190'],
            'format' => ['nullable', 'in:csv,xlsx'],
        ]);
        $query = Inquiry::query()->orderBy('id');
        if (!empty($filters['forms'])) {
            $query->whereIn('service', $filters['forms']);
        }
        $rows = function () use ($query) {
            yield ['ID', 'Date', 'Name', 'Email', 'Phone', 'Form', 'Status', 'Message'];
            foreach ($query->cursor() as $lead) {
                yield [$lead->id, $lead->created_at->format('Y-m-d H:i:s'), $lead->name, $lead->email,
                    $lead->phone, $lead->service, $lead->status, $lead->message];
            }
        };

        if (($filters['format'] ?? 'csv') === 'xlsx') {
            return \App\Support\LeadWorkbook::download($rows());
        }
        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            foreach ($rows() as $row) {
                $safe = array_map(function ($value) {
                    $value = (string) $value;
                    return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) ? "'" . $value : $value;
                }, $row);
                fputcsv($file, $safe, ',', '"', '');
            }
            fclose($file);
        }, 'clean-jean-leads.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
