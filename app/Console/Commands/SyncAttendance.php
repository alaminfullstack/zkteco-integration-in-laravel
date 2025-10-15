<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ZKTecoService;

class SyncAttendance extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'zkteco:sync 
                            {--users : Sync users only}
                            {--attendance : Sync attendance only}
                            {--clear : Clear device logs after sync}';

    /**
     * The console command description.
     */
    protected $description = 'Sync data from ZKTeco device';

    protected $zktecoService;

    /**
     * Create a new command instance.
     */
    public function __construct(ZKTecoService $zktecoService)
    {
        parent::__construct();
        $this->zktecoService = $zktecoService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting ZKTeco sync...');

        // Test connection first
        $this->info('Testing device connection...');
        if (!$this->zktecoService->testConnection()) {
            $this->error('Failed to connect to ZKTeco device');
            return Command::FAILURE;
        }
        $this->info('Connection successful!');

        $syncUsers = $this->option('users') || !$this->option('attendance');
        $syncAttendance = $this->option('attendance') || !$this->option('users');

        // Sync users
        if ($syncUsers) {
            $this->info('Syncing users...');
            $userCount = $this->zktecoService->syncUsers();
            $this->info("Synced {$userCount} users");
        }

        // Sync attendance
        if ($syncAttendance) {
            $this->info('Syncing attendance...');
            $attendanceCount = $this->zktecoService->syncAttendance();
            $this->info("Synced {$attendanceCount} attendance records");

            // Clear device logs if requested
            if ($this->option('clear') || config('zkteco.clear_after_sync')) {
                $this->info('Clearing device logs...');
                if ($this->zktecoService->clearAttendance()) {
                    $this->info('Device logs cleared successfully');
                } else {
                    $this->error('Failed to clear device logs');
                }
            }
        }

        $this->info('Sync completed!');
        return Command::SUCCESS;
    }
}