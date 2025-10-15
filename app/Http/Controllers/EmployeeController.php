<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees
     */
    public function index(Request $request)
    {
        $query = Employee::query();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Department filter
        if ($request->has('department') && $request->department != '') {
            $query->where('department', $request->department);
        }

        $employees = $query->withCount('attendances')
            ->orderBy('name')
            ->paginate(20);

        $departments = Employee::distinct()->pluck('department')->filter();

        return view('employees.index', compact('employees', 'departments'));
    }

    /**
     * Show employee details
     */
    public function show($id)
    {
        $employee = Employee::with(['attendances' => function($query) {
            $query->orderBy('timestamp', 'desc')->limit(50);
        }])->findOrFail($id);

        // Calculate attendance statistics
        $stats = [
            'total_days' => $employee->attendances()
                ->distinct('DATE(timestamp)')
                ->count(),
            'this_month' => $employee->attendances()
                ->whereMonth('timestamp', now()->month)
                ->whereYear('timestamp', now()->year)
                ->distinct('DATE(timestamp)')
                ->count(),
            'check_ins' => $employee->attendances()
                ->where('state', 0)
                ->count(),
            'check_outs' => $employee->attendances()
                ->where('state', 1)
                ->count(),
        ];

        return view('employees.show', compact('employee', 'stats'));
    }

    /**
     * Update employee information
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'department' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail($id);
        $employee->update($validated);

        return redirect()
            ->route('employees.show', $id)
            ->with('success', 'Employee updated successfully');
    }

    /**
     * Delete employee
     */
    public function destroy($id)
    {
        $employee = Employee::findOrFail($id);
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee deleted successfully');
    }

    /**
     * Get employee attendance summary
     */
    public function attendanceSummary($id, Request $request)
    {
        $employee = Employee::findOrFail($id);
        
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $attendances = $employee->attendances()
            ->whereMonth('timestamp', $month)
            ->whereYear('timestamp', $year)
            ->orderBy('timestamp')
            ->get()
            ->groupBy(function($item) {
                return $item->timestamp->format('Y-m-d');
            });

        $summary = [];
        foreach ($attendances as $date => $records) {
            $checkIn = $records->where('state', 0)->first();
            $checkOut = $records->where('state', 1)->last();

            $summary[] = [
                'date' => $date,
                'check_in' => $checkIn ? $checkIn->timestamp->format('H:i:s') : null,
                'check_out' => $checkOut ? $checkOut->timestamp->format('H:i:s') : null,
                'total_hours' => $checkIn && $checkOut 
                    ? round($checkIn->timestamp->diffInHours($checkOut->timestamp), 2)
                    : null,
                'status' => $checkIn && $checkOut ? 'Complete' : 'Incomplete',
            ];
        }

        return response()->json([
            'success' => true,
            'employee' => $employee,
            'summary' => $summary,
            'month' => $month,
            'year' => $year,
        ]);
    }

    /**
     * Export employee attendance report
     */
    public function exportAttendance($id, Request $request)
    {
        $employee = Employee::findOrFail($id);
        
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $attendances = $employee->attendances()
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->orderBy('timestamp')
            ->get();

        $filename = "employee_{$employee->employee_id}_attendance_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($employee, $attendances) {
            $file = fopen('php://output', 'w');
            
            // Add employee info header
            fputcsv($file, ['Employee Report']);
            fputcsv($file, ['Name', $employee->name]);
            fputcsv($file, ['Employee ID', $employee->employee_id]);
            fputcsv($file, ['Department', $employee->department]);
            fputcsv($file, ['']);
            
            // Add attendance data
            fputcsv($file, ['Date', 'Time', 'State', 'Type']);

            foreach ($attendances as $attendance) {
                fputcsv($file, [
                    $attendance->timestamp->format('Y-m-d'),
                    $attendance->timestamp->format('H:i:s'),
                    $attendance->state_text,
                    $attendance->type,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}