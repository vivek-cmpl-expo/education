<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class ActivityController extends Controller
{
    private const EMPLOYEE_FIELDS = ['name', 'address', 'contact_number', 'role'];

    public function index(Request $request): View
    {
        $event  = $request->query('event', '');
        $search = trim($request->query('search', ''));

        $activities = Activity::query()
            ->where('log_name', 'employee')
            ->when($event,  fn($q) => $q->where('event', $event))
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.attributes.name')) LIKE ?", ["%{$search}%"])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.old.name')) LIKE ?", ["%{$search}%"]);
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('activities.index', compact('activities', 'event', 'search'));
    }

    /**
     * JSON API — paginated activities for the dynamic activity log page.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $event  = $request->query('event', '');
        $search = trim($request->query('search', ''));
        $page   = max((int) $request->query('page', 1), 1);

        $activities = Activity::query()
            ->where('log_name', 'employee')
            ->when($event,  fn($q) => $q->where('event', $event))
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.attributes.name')) LIKE ?", ["%{$search}%"])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.old.name')) LIKE ?", ["%{$search}%"]);
            }))
            ->latest()
            ->paginate(20, ['*'], 'page', $page);

        return response()->json($activities);
    }

    /**
     * Restore a deleted employee using the values stored in the activity log.
     */
    public function restore(Activity $activity): RedirectResponse
    {
        if ($activity->event !== 'deleted') {
            return back()->with('error', 'Only deleted employees can be restored.');
        }

        $attrs = Arr::only($activity->properties['attributes'] ?? [], self::EMPLOYEE_FIELDS);

        if (empty($attrs)) {
            return back()->with('error', 'No data found in activity log to restore.');
        }

        $employee = Employee::create($attrs);

        return back()->with('success', "Employee \"{$employee->name}\" has been restored successfully.");
    }

    /**
     * Revert an updated employee back to their previous values using activity log old data.
     */
    public function revert(Activity $activity): RedirectResponse
    {
        if ($activity->event !== 'updated') {
            return back()->with('error', 'Only updated records can be reverted.');
        }

        $old = Arr::only($activity->properties['old'] ?? [], self::EMPLOYEE_FIELDS);

        if (empty($old)) {
            return back()->with('error', 'No previous values found in activity log.');
        }

        $employee = Employee::find($activity->subject_id);

        if (! $employee) {
            return back()->with('error', 'Employee no longer exists. They may have been deleted.');
        }

        $employee->update($old);

        return back()->with('success', "Employee \"{$employee->name}\" has been reverted to previous values.");
    }
}
