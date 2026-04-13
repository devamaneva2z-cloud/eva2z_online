<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Exception;

class StopGpsServer extends Command
{
    protected $signature = 'gps:stop {--g|graceful : Stop gracefully}';
    protected $description = 'Stop the GPS tracking server';
    
// app/Console/Commands/StopGpsServer.php

public function handle()
{
    try {
        $pidFile = storage_path('app/gps-server.pid');

        if (!file_exists($pidFile)) {
            // Fallback check for running processes
            exec("pgrep -f 'php artisan gps:start'", $output, $result);
            if (!empty($output)) {
                $this->error('Server running but PID file missing. Force stopping...');
                exec('pkill -9 -f "php artisan gps:start"');
                return 0;
            }
            $this->error('Server not running');
            return 1;
        }

        $pid = (int)file_get_contents($pidFile);
        
        // Graceful shutdown
        posix_kill($pid, SIGINT);
        sleep(2);  // Wait for cleanup
        
        if (!file_exists($pidFile)) {
            $this->info("Stopped server (PID: $pid)");
            return 0;
        }
        
        // Fallback force kill
        $this->warn("Graceful stop failed. Force stopping...");
        posix_kill($pid, SIGKILL);
        unlink($pidFile);
        $this->info("Force-stopped server (PID: $pid)");
        return 0;
        
    } catch (Exception $e) {
        $this->error('Stop error: '.$e->getMessage());
        return 1;
    }
}

}