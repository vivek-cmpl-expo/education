<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EmployeeController extends Controller
{
    private const CACHE_TTL = 3600;

    public function index(Request $request): JsonResponse
    {
        $search  = trim($request->query('search', ''));
        $role    = $request->query('role', '');
        $perPage = min((int) $request->query('per_page', 10), 100);
        $page    = max((int) $request->query('page', 1), 1);

        $cacheKey = 'list:' . md5("s={$search}&r={$role}&pp={$perPage}&p={$page}");

        $result = Cache::tags(['employees'])->remember($cacheKey, self::CACHE_TTL, function () use ($search, $role, $perPage, $page) {
            return Employee::query()
                ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                    $q->where('name',           'like', "%{$search}%")
                        ->orWhere('role',           'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('address',        'like', "%{$search}%");
                }))
                ->when($role, fn($q) => $q->where('role', $role))
                ->orderBy('id', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);
        });

        return response()->json($result);
    }

    public function show(Employee $employee): JsonResponse
    {
        $data = Cache::tags(['employees'])->remember(
            "single:{$employee->id}",
            self::CACHE_TTL,
            fn() => $employee
        );

        return response()->json($data);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'address'        => 'required|string',
            'contact_number' => 'required|string|max:20',
            'role'           => 'required|string|max:100',
        ]);

        $employee = Employee::create($validated);

        return response()->json($employee, 201);
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $validated = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'address'        => 'sometimes|string',
            'contact_number' => 'sometimes|string|max:20',
            'role'           => 'sometimes|string|max:100',
        ]);

        $employee->update($validated);

        return response()->json($employee);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $employee->delete();

        return response()->json(['message' => 'Employee deleted']);
    }
}
