<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    /**
     * Daily attendance report
     */
    public function dailyReport(Request $request)
    {
        $date = $request->get('date', today()->format('Y-m-d'));
        
        $employees = Employee::with(['attendances' => function($query) use ($date) {
            $query->whereDate('timestamp', $date)
                  ->orderBy('timestamp');
        }])->get();

        $report = $employees->map(function($employee) {
            $attendances = $employee->attendances;
            $checkIn = $attendances->where('state', 0)->first();
            $checkOut = $attendances->where('state', 1)->last();

            return [
                'employee_id' => $employee->employee_id,
                'name' => $employee->name,
                'department' => $employee->department,
                'check_in' => $checkIn ? $checkIn->timestamp->format('H:i:s') : '-',
                'check_out' => $checkOut ? $checkOut->timestamp->format('H:i:s') : '-',
                'status' => $checkIn ? 'Present' : 'Absent',
                'late' => $checkIn && $checkIn->timestamp->format('H:i') > '09:00' ? 'Yes' : 'No',
                'working_hours' => $checkIn && $checkOut 
                    ? round($checkIn->timestamp->diffInHours($checkOut->timestamp), 2) 
                    : 0,
            ];
        });

        return view('reports.daily', compact('report', 'date'));
    }

    /**
     * Monthly attendance summary
     */
    public function monthlyReport(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $employees = Employee::all();
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        $report = $employees->map(function($employee) use ($month, $year, $daysInMonth) {
            $attendances = $employee->attendances()
                ->whereMonth('timestamp', $month)
                ->whereYear('timestamp', $year)
                ->get()
                ->groupBy(function($item) {
                    return $item->timestamp->format('Y-m-d');
                });

            $presentDays = $attendances->count();
            $absentDays = $daysInMonth - $presentDays;
            $lateDays = $attendances->filter(function($dayAttendances) {
                $checkIn = $dayAttendances->where('state', 0)->first();
                return $checkIn && $checkIn->timestamp->format('H:i') > '09:00';
            })->count();

            $totalHours = 0;
            foreach ($attendances as $dayAttendances) {
                $checkIn = $dayAttendances->where('state', 0)->first();
                $checkOut = $dayAttendances->where('state', 1)->last();
                if ($checkIn && $checkOut) {
                    $totalHours += $checkIn->timestamp->diffInHours($checkOut->timestamp);
                }
            }

            return [
                'employee_id' => $employee->employee_id,
                'name' => $employee->name,
                'department' => $employee->department,
                'present_days' => $presentDays,
                'absent_days' => $absentDays,
                'late_days' => $lateDays,
                'total_hours' => round($totalHours, 2),
                'avg_hours_per_day' => $presentDays > 0 ? round($totalHours / $presentDays, 2) : 0,
            ];
        });

        return view('reports.monthly', compact('report', 'month', 'year', 'daysInMonth'));
    }

    /**
     * Late arrivals report
     */
    public function lateArrivals(Request $request)
    {
        $startDate = $request->get('start_date', today()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', today()->format('Y-m-d'));
        $lateTime = $request->get('late_time', '09:00:00');

        $lateAttendances = Attendance::with('employee')
            ->where('state', 0) // Check-in only
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->whereTime('timestamp', '>', $lateTime)
            ->orderBy('timestamp', 'desc')
            ->get()
            ->map(function($attendance) use ($lateTime) {
                $scheduledTime = Carbon::parse($attendance->timestamp->format('Y-m-d') . ' ' . $lateTime);
                $minutesLate = $scheduledTime->diffInMinutes($attendance->timestamp);
                
                return [
                    'employee_id' => $attendance->employee->employee_id,
                    'name' => $attendance->employee->name,
                    'department' => $attendance->employee->department,
                    'date' => $attendance->timestamp->format('Y-m-d'),
                    'check_in_time' => $attendance->timestamp->format('H:i:s'),
                    'minutes_late' => $minutesLate,
                ];
            });

        return view('reports.late-arrivals', compact('lateAttendances', 'startDate', 'endDate', 'lateTime'));
    }

    /**
     * Department wise report
     */
    public function departmentReport(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $departments = Employee::distinct()->pluck('department')->filter();
        
        $report = $departments->map(function($department) use ($month, $year) {
            $employees = Employee::where('department', $department)->get();
            $totalEmployees = $employees->count();
            
            $attendanceCount = Attendance::whereIn('employee_id', $employees->pluck('id'))
                ->whereMonth('timestamp', $month)
                ->whereYear('timestamp', $year)
                ->where('state', 0)
                ->distinct('employee_id', DB::raw('DATE(timestamp)'))
                ->count();

            $daysInMonth = Carbon::create($year, $month)->daysInMonth;
            $expectedAttendance = $totalEmployees * $daysInMonth;
            $attendanceRate = $expectedAttendance > 0 
                ? round(($attendanceCount / $expectedAttendance) * 100, 2) 
                : 0;

            return [
                'department' => $department,
                'total_employees' => $totalEmployees,
                'total_attendance' => $attendanceCount,
                'expected_attendance' => $expectedAttendance,
                'attendance_rate' => $attendanceRate,
            ];
        });

        return view('reports.department', compact('report', 'month', 'year'));
    }

    /**
     * Export daily report as CSV
     */
    public function exportDaily(Request $request)
    {
        $date = $request->get('date', today()->format('Y-m-d'));
        
        $employees = Employee::with(['attendances' => function($query) use ($date) {
            $query->whereDate('timestamp', $date)->orderBy('timestamp');
        }])->get();

        $filename = "daily_report_{$date}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($employees, $date) {
            $file = fopen('php://output', 'w');
            
            fputcsv($file, ['Daily Attendance Report']);
            fputcsv($file, ['Date', $date]);
            fputcsv($file, ['']);
            fputcsv($file, ['Employee ID', 'Name', 'Department', 'Check In', 'Check Out', 'Status', 'Late', 'Working Hours']);

            foreach ($employees as $employee) {
                $attendances = $employee->attendances;
                $checkIn = $attendances->where('state', 0)->first();
                $checkOut = $attendances->where('state', 1)->last();

                fputcsv($file, [
                    $employee->employee_id,
                    $employee->name,
                    $employee->department,
                    $checkIn ? $checkIn->timestamp->format('H:i:s') : '-',
                    $checkOut ? $checkOut->timestamp->format('H:i:s') : '-',
                    $checkIn ? 'Present' : 'Absent',
                    $checkIn && $checkIn->timestamp->format('H:i') > '09:00' ? 'Yes' : 'No',
                    $checkIn && $checkOut ? round($checkIn->timestamp->diffInHours($checkOut->timestamp), 2) : 0,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export monthly report as CSV
     */
    public function exportMonthly(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $employees = Employee::all();
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        $filename = "monthly_report_{$year}_{$month}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($employees, $month, $year, $daysInMonth) {
            $file = fopen('php://output', 'w');
            
            fputcsv($file, ['Monthly Attendance Report']);
            fputcsv($file, ['Month', Carbon::create($year, $month)->format('F Y')]);
            fputcsv($file, ['']);
            fputcsv($file, ['Employee ID', 'Name', 'Department', 'Present Days', 'Absent Days', 'Late Days', 'Total Hours', 'Avg Hours/Day']);

            foreach ($employees as $employee) {
                $attendances = $employee->attendances()
                    ->whereMonth('timestamp', $month)
                    ->whereYear('timestamp', $year)
                    ->get()
                    ->groupBy(function($item) {
                        return $item->timestamp->format('Y-m-d');
                    });

                $presentDays = $attendances->count();
                $absentDays = $daysInMonth - $presentDays;
                
                $lateDays = $attendances->filter(function($dayAttendances) {
                    $checkIn = $dayAttendances->where('state', 0)->first();
                    return $checkIn && $checkIn->timestamp->format('H:i') > '09:00';
                })->count();

                $totalHours = 0;
                foreach ($attendances as $dayAttendances) {
                    $checkIn = $dayAttendances->where('state', 0)->first();
                    $checkOut = $dayAttendances->where('state', 1)->last();
                    if ($checkIn && $checkOut) {
                        $totalHours += $checkIn->timestamp->diffInHours($checkOut->timestamp);
                    }
                }

                fputcsv($file, [
                    $employee->employee_id,
                    $employee->name,
                    $employee->department,
                    $presentDays,
                    $absentDays,
                    $lateDays,
                    round($totalHours, 2),
                    $presentDays > 0 ? round($totalHours / $presentDays, 2) : 0,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}