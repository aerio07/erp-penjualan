<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'permissions:sync {--prune : Hapus permission yang route-nya sudah tidak ada}';

    protected $description = 'Daftarkan permission dari semua route yang memakai middleware "permission" ke tabel permissions';

    public function handle(): int
    {
        $names = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('permission', $route->gatherMiddleware(), true))
            ->map(fn ($route) => PermissionRegistry::forRoute($route->getName()))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $existing = Permission::pluck('name');
        $new = $names->diff($existing);

        foreach ($new as $name) {
            [$module, $action] = PermissionRegistry::split($name);
            Permission::create(['name' => $name, 'module' => $module, 'action' => $action]);
            $this->line("  + {$name}");
        }

        $orphans = $existing->diff($names);
        if ($this->option('prune') && $orphans->isNotEmpty()) {
            Permission::whereIn('name', $orphans)->delete();
            $orphans->each(fn ($n) => $this->line("  - {$n}"));
        } elseif ($orphans->isNotEmpty()) {
            $this->warn($orphans->count() . ' permission tidak lagi punya route (pakai --prune untuk menghapus).');
        }

        $this->info("Permission baru: {$new->count()}, total route terlindungi: {$names->count()}.");
        $this->comment('Permission baru belum diberikan ke role mana pun; atur di menu Role & Hak Akses.');

        return self::SUCCESS;
    }
}
