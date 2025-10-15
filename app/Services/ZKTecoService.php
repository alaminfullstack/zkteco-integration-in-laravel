<?php

namespace App\Services;

use Rats\Zkteco\Lib\ZKTeco;
use App\Models\Employee;
use App\Models\Attendance;
use Illuminate\Support\Facades\Log;
use Exception;

class ZKTecoService
{
    protected $zk;
    protected $ip;
    protected $port;

    public function __construct()
    {
        $this->ip = config('zkteco.ip', '192.168.1.201');
        $this->port = config('zkteco.port', 4370);
    }

    /**
     * Connect to device
     */
    public function connect()
    {
        try {
            $this->zk = new ZKTeco($this->ip, $this->port);
            
            if ($this->zk->connect()) {
                Log::info('Successfully connected to ZKTeco device');
                return true;
            }
            
            Log::error('Failed to connect to ZKTeco device');
            return false;
        } catch (Exception $e) {
            Log::error('ZKTeco connection error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Disconnect from device
     */
    public function disconnect()
    {
        if ($this->zk) {
            $this->zk->disconnect();
        }
    }

    /**
     * Get device information
     */
    public function getDeviceInfo()
    {
        if (!$this->connect()) {
            return null;
        }

        try {
            $info = [
                'platform' => $this->zk->platform(),
                'firmware_version' => $this->zk->fmVersion(),
                'work_code' => $this->zk->workCode(),
                'device_name' => $this->zk->deviceName(),
                'serial_number' => $this->zk->serialNumber(),
            ];

            $this->disconnect();
            return $info;
        } catch (Exception $e) {
            Log::error('Error getting device info: ' . $e->getMessage());
            $this->disconnect();
            return null;
        }
    }

    /**
     * Get all users from device
     */
    public function getUsers()
    {
        if (!$this->connect()) {
            return [];
        }

        try {
            $users = $this->zk->getUser();
            $this->disconnect();
            return $users;
        } catch (Exception $e) {
            Log::error('Error getting users: ' . $e->getMessage());
            $this->disconnect();
            return [];
        }
    }

    /**
     * Sync users from device to database
     */
    public function syncUsers()
    {
        $users = $this->getUsers();
        $synced = 0;

        foreach ($users as $user) {
            try {
                Employee::updateOrCreate(
                    ['uid' => $user['uid']],
                    [
                        'employee_id' => $user['userid'],
                        'name' => $user['name'],
                    ]
                );
                $synced++;
            } catch (Exception $e) {
                Log::error('Error syncing user: ' . $e->getMessage());
            }
        }

        return $synced;
    }

    /**
     * Get attendance logs from device
     */
    public function getAttendance()
    {
        if (!$this->connect()) {
            return [];
        }

        try {
            $attendance = $this->zk->getAttendance();
            $this->disconnect();
            return $attendance;
        } catch (Exception $e) {
            Log::error('Error getting attendance: ' . $e->getMessage());
            $this->disconnect();
            return [];
        }
    }

    /**
     * Sync attendance from device to database
     */
    public function syncAttendance()
    {
        $attendances = $this->getAttendance();
        $synced = 0;

        foreach ($attendances as $record) {
            try {
                // Find employee by UID
                $employee = Employee::where('uid', $record['uid'])->first();
                
                if (!$employee) {
                    Log::warning("Employee not found for UID: {$record['uid']}");
                    continue;
                }

                // Check if record already exists
                $exists = Attendance::where('employee_id', $employee->id)
                    ->where('timestamp', $record['timestamp'])
                    ->exists();

                if (!$exists) {
                    Attendance::create([
                        'employee_id' => $employee->id,
                        'uid' => $record['uid'],
                        'state' => $record['state'],
                        'timestamp' => $record['timestamp'],
                        'type' => $record['type'] ?? 'finger',
                    ]);
                    $synced++;
                }
            } catch (Exception $e) {
                Log::error('Error syncing attendance: ' . $e->getMessage());
            }
        }

        return $synced;
    }

    /**
     * Clear attendance logs from device
     */
    public function clearAttendance()
    {
        if (!$this->connect()) {
            return false;
        }

        try {
            $result = $this->zk->clearAttendance();
            $this->disconnect();
            return $result;
        } catch (Exception $e) {
            Log::error('Error clearing attendance: ' . $e->getMessage());
            $this->disconnect();
            return false;
        }
    }

    /**
     * Test device connection
     */
    public function testConnection()
    {
        if ($this->connect()) {
            $this->disconnect();
            return true;
        }
        return false;
    }

    /**
     * Enable/Disable device
     */
    public function enableDevice()
    {
        if (!$this->connect()) {
            return false;
        }

        try {
            $this->zk->enableDevice();
            $this->disconnect();
            return true;
        } catch (Exception $e) {
            Log::error('Error enabling device: ' . $e->getMessage());
            $this->disconnect();
            return false;
        }
    }

    public function disableDevice()
    {
        if (!$this->connect()) {
            return false;
        }

        try {
            $this->zk->disableDevice();
            $this->disconnect();
            return true;
        } catch (Exception $e) {
            Log::error('Error disabling device: ' . $e->getMessage());
            $this->disconnect();
            return false;
        }
    }
}