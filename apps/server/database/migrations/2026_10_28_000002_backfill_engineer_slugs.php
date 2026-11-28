<?php

use App\Models\Engineer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $engineers = Engineer::with('user')->whereNull('slug')->orWhere('slug', '')->get();
        foreach ($engineers as $engineer) {
            $base = Str::slug($engineer->user?->name ?? 'engineer-' . $engineer->id);
            $slug = $base ?: 'engineer-' . $engineer->id;
            $c = 1;
            while (Engineer::where('slug', $slug)->where('id', '!=', $engineer->id)->exists()) {
                $slug = "{$base}-{$c}";
                $c++;
            }
            $engineer->update(['slug' => $slug]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};

