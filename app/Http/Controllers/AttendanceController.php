<?php

namespace App\Http\Controllers;

use App\Services\ZKTecoService;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    protected $zktecoService;

    public function __construct(ZKTecoService $zktecoService)
    {
        $this->zktecoService = $zktecoService;
    }

    /**
     * Display attendance dashboard
     */
    public function index(Request $request)
    {
        $date = $request->get('date', today()->format('Y-m-d'));
        
        $attendances = Attendance::with('employee')
            ->whereDate('timestamp', $date)
            ->orderBy('timestamp', 'desc')
            ->paginate(50);

        $stats = [
            'total_employees' => Employee::count(),
            'present_today' => Attendance::whereDate('timestamp', today())
                ->distinct('employee_id')
                ->count(),
            'total_records_today' => Attendance::whereDate('timestamp', today())->count(),
        ];

        return view('attendance.index', compact('attendances', 'stats', 'date'));
    }

    /**
     * Test device connection
     */
    public function testConnection()
    {
        $connected = $this->zktecoService->testConnection();
        
        if ($connected) {
            $deviceInfo = $this->zktecoService->getDeviceInfo();
            return response()->json([
                'success' => true,
                'message' => 'Successfully connected to ZKTeco device',
                'device_info' => $deviceInfo,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to connect to ZKTeco device',
        ], 500);
    }

    /**
     * Get device information
     */
    public function deviceInfo()
    {
        $info = $this->zktecoService->getDeviceInfo();
        
        if ($info) {
            return response()->json([
                'success' => true,
                'data' => $info,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to get device information',
        ], 500);
    }

    /**
     * Sync users from device
     */
    public function syncUsers()
    {
        try {
            $synced = $this->zktecoService->syncUsers();
            
            return response()->json([
                'success' => true,
                'message' => "Successfully synced {$synced} users",
                'count' => $synced,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing users: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync attendance from device
     */
    public function syncAttendance()
    {
        try {
            $synced = $this->zktecoService->syncAttendance();
            
            return response()->json([
                'success' => true,
                'message' => "Successfully synced {$synced} attendance records",
                'count' => $synced,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing attendance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear attendance logs from device
     */
    public function clearAttendance()
    {
        try {
            $result = $this->zktecoService->clearAttendance();
            
            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Successfully cleared attendance logs from device',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to clear attendance logs',
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error clearing attendance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get employee attendance report
     */
    public function employeeReport($id, Request $request)
    {
        $employee = Employee::findOrFail($id);
        
        $startDate = $request->get('start_date', today()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', today()->format('Y-m-d'));

        $attendances = Attendance::where('employee_id', $id)
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->orderBy('timestamp', 'desc')
            ->get();

        return view('attendance.employee-report', compact('employee', 'attendances', 'startDate', 'endDate'));
    }

    /**
     * Export attendance report
     */
    public function export(Request $request)
    {
        $startDate = $request->get('start_date', today()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', today()->format('Y-m-d'));

        $attendances = Attendance::with('employee')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->orderBy('timestamp', 'desc')
            ->get();

        // Return as CSV
        $filename = "attendance_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($attendances) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Employee ID', 'Name', 'Date', 'Time', 'State', 'Type']);

            foreach ($attendances as $attendance) {
                fputcsv($file, [
                    $attendance->employee->employee_id,
                    $attendance->employee->name,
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